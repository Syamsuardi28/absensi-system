<?xml version="1.0" encoding="UTF-8"?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:o="urn:schemas-microsoft-com:office:office"
 xmlns:x="urn:schemas-microsoft-com:office:excel"
 xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">
  <Worksheet ss:Name="Laporan Absensi">
    <Table>
      <Row>
        <Cell><Data ss:Type="String">Nama</Data></Cell>
        <Cell><Data ss:Type="String">Tanggal</Data></Cell>
        <Cell><Data ss:Type="String">Jam</Data></Cell>
        <Cell><Data ss:Type="String">Status</Data></Cell>
        <Cell><Data ss:Type="String">Kelas</Data></Cell>
        <Cell><Data ss:Type="String">Tipe</Data></Cell>
        <Cell><Data ss:Type="String">Mapel</Data></Cell>
      </Row>
      @foreach ($rows as $row)
        <Row>
          <Cell><Data ss:Type="String">{{ $row->user?->name }}</Data></Cell>
          <Cell><Data ss:Type="String">{{ $row->scan_time?->format('Y-m-d') }}</Data></Cell>
          <Cell><Data ss:Type="String">{{ $row->scan_time?->format('H:i') }}</Data></Cell>
          <Cell><Data ss:Type="String">{{ $row->status?->label() }}</Data></Cell>
          <Cell><Data ss:Type="String">{{ $row->user?->student?->class?->name ?? $row->schedule?->class?->name }}</Data></Cell>
          <Cell><Data ss:Type="String">{{ $row->type?->label() }}</Data></Cell>
          <Cell><Data ss:Type="String">{{ $row->schedule?->subject?->name }}</Data></Cell>
        </Row>
      @endforeach
    </Table>
  </Worksheet>
</Workbook>
