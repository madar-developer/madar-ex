<table>
    <thead>
        <tr>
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
        @foreach($items as $i => $record)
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
        @endforeach
    </tbody>
</table>
