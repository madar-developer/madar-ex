<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body {
            font-family: dejavusans, sans-serif;
            direction: rtl;
            color: #111;
            font-size: 11px;
        }
        .title {
            text-align: center;
            font-size: 16px;
            font-weight: bold;
            background: #EEECE1;
            border: 1px solid #999;
            padding: 8px 6px;
            margin: 0 0 8px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #777;
            padding: 5px 4px;
            text-align: center;
            vertical-align: middle;
        }
        .meta th {
            background: #EEECE1;
            font-weight: bold;
        }
        .head th {
            background: #EEECE1;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="title">{{ $title }}</div>
    <table class="meta" style="margin-bottom: 10px;">
        <tr>
            <th>السائق</th>
            <td>{{ $filters['driver'] }}</td>
            <th>النوع</th>
            <td>{{ $filters['type'] }}</td>
            <th>الحالة</th>
            <td>{{ $filters['status'] }}</td>
        </tr>
        <tr>
            <th>التاريخ من</th>
            <td>{{ $filters['date_from'] }}</td>
            <th>التاريخ إلى</th>
            <td>{{ $filters['date_to'] }}</td>
            <th>عدد السجلات</th>
            <td>{{ $records->count() }}</td>
        </tr>
    </table>
    <table>
        <thead>
            <tr class="head">
                <th>#</th>
                <th>السائق</th>
                <th>النوع</th>
                <th>الدائرة</th>
                <th>المسافة (م)</th>
                <th>الحالة</th>
                <th>التاريخ</th>
                <th>ملاحظات</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records as $i => $record)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $record->driver ? $record->driver->first_name.' '.$record->driver->last_name : '-' }}</td>
                <td>{{ $record->type === 'check_in' ? 'حضور' : 'انصراف' }}</td>
                <td>{{ $record->geofence ? $record->geofence->name : '-' }}</td>
                <td>{{ $record->distance_meters !== null ? round($record->distance_meters) : '-' }}</td>
                <td>{{ $record->within_geofence ? 'مقبول' : 'مرفوض' }}</td>
                <td>{{ optional($record->created_at)->format('Y-m-d H:i') }}</td>
                <td>{{ $record->notes ?: '-' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="8">لا توجد سجلات</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
