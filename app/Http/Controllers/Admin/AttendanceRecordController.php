<?php

namespace App\Http\Controllers\Admin;

use App\Exports\GeneralExport;
use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\Driver;
use Carbon\Carbon;
use Excel;
use Illuminate\Http\Request;
use PDF;

class AttendanceRecordController extends Controller
{
    public function __construct()
    {
        $this->middleware('Permission:driver_show', ['only' => ['index', 'exportExcel', 'exportPdf']]);
    }

    public function index(Request $request)
    {
        $title = 'سجل الحضور والانصراف';
        $records = $this->filteredQuery($request)->paginate(30);
        $drivers = Driver::orderBy('first_name')->get(['id', 'first_name', 'last_name']);

        return view('admin.attendance-records.index', compact('records', 'drivers', 'title'));
    }

    public function exportExcel(Request $request)
    {
        $records = $this->filteredQuery($request)->get();

        return Excel::download(
            new GeneralExport('admin.reports.attendance-records-excel', $records),
            'attendance-records-'.Carbon::now()->toDateString().'.xlsx'
        );
    }

    public function exportPdf(Request $request)
    {
        $title = 'سجل الحضور والانصراف';
        $records = $this->filteredQuery($request)->get();
        $filters = $this->filterSummary($request);

        $pdf = PDF::loadView('admin.reports.pdf.attendance-records', compact('records', 'title', 'filters'));

        return $pdf->download('attendance-records-'.Carbon::now()->toDateString().'.pdf');
    }

    protected function filteredQuery(Request $request)
    {
        $query = AttendanceRecord::with(['driver', 'geofence'])
            ->orderByDesc('created_at');

        if ($request->filled('driver_id')) {
            $query->where('driver_id', $request->driver_id);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('date') && ! $request->filled('date_from') && ! $request->filled('date_to')) {
            $query->whereDate('created_at', $request->date);
        }

        if ($request->filled('within_geofence')) {
            $query->where('within_geofence', $request->within_geofence === '1');
        }

        return $query;
    }

    protected function filterSummary(Request $request): array
    {
        $driverName = 'الكل';
        if ($request->filled('driver_id')) {
            $driver = Driver::find($request->driver_id);
            $driverName = $driver ? trim($driver->first_name.' '.$driver->last_name) : $request->driver_id;
        }

        $type = 'الكل';
        if ($request->type === 'check_in') {
            $type = 'حضور';
        } elseif ($request->type === 'check_out') {
            $type = 'انصراف';
        }

        $status = 'الكل';
        if ($request->within_geofence === '1') {
            $status = 'مقبول';
        } elseif ($request->within_geofence === '0') {
            $status = 'مرفوض';
        }

        return [
            'driver' => $driverName,
            'type' => $type,
            'date_from' => $request->get('date_from') ?: ($request->get('date') ?: '-'),
            'date_to' => $request->get('date_to') ?: ($request->get('date') ?: '-'),
            'status' => $status,
        ];
    }
}
