<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /** Status yang dihitung sebagai pendapatan terkonfirmasi. */
    private const REVENUE_STATUSES = ['checked_in', 'checked_out'];

    private const STATUSES = ['pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled'];

    private const STATUS_LABELS = [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'checked_in' => 'Checked-In',
        'checked_out' => 'Checked-Out',
        'cancelled' => 'Dibatalkan',
    ];

    public function index(Request $request)
    {
        [$start, $end, $status] = $this->resolveFilters($request);

        // Kartu KPI: hanya reservasi berstatus checked_in & checked_out dalam rentang tanggal
        $revenueQuery = $this->baseQuery($start, $end)->whereIn('status', self::REVENUE_STATUSES);
        $kpi = [
            'revenue' => (int) (clone $revenueQuery)->sum('total_price'),
            'nights' => (int) (clone $revenueQuery)->sum('total_nights'),
            'transactions' => (clone $revenueQuery)->count(),
        ];

        // Tabel rincian: mengikuti filter tanggal + status
        $detailQuery = $this->baseQuery($start, $end, $status)
            ->with(['user:id,name', 'room.roomType:id,name'])
            ->orderByDesc('check_in_date')
            ->orderByDesc('id');

        // Mode cetak menampilkan seluruh baris (tanpa paginasi)
        $printMode = $request->boolean('print');
        $transactions = $printMode
            ? $detailQuery->get()
            : $detailQuery->paginate(15)->withQueryString();

        return view('reports.index', [
            'start' => $start,
            'end' => $end,
            'status' => $status,
            'statusLabels' => self::STATUS_LABELS,
            'kpi' => $kpi,
            'transactions' => $transactions,
            'printMode' => $printMode,
        ]);
    }

    /**
     * Unduh laporan operasional berformat Microsoft Excel (.xls) lengkap dengan styling & rumus.
     */
    public function export(Request $request): StreamedResponse
    {
        [$start, $end, $status] = $this->resolveFilters($request);

        $revenueQuery = $this->baseQuery($start, $end)->whereIn('status', self::REVENUE_STATUSES);
        $kpi = [
            'revenue' => (int) (clone $revenueQuery)->sum('total_price'),
            'nights' => (int) (clone $revenueQuery)->sum('total_nights'),
            'transactions' => (clone $revenueQuery)->count(),
        ];

        $transactions = $this->baseQuery($start, $end, $status)
            ->with(['user:id,name', 'room.roomType:id,name'])
            ->orderByDesc('check_in_date')
            ->orderByDesc('id')
            ->get();

        $period = $start->format('d M Y') . ' – ' . $end->format('d M Y');
        $statusText = $status ? (self::STATUS_LABELS[$status] ?? $status) : 'Semua Status';
        $printedAt = now()->format('d M Y, H:i') . ' WIB';
        $printedBy = auth()->user()?->name ?? 'Admin';

        $filename = 'Laporan-Svara-Hotel-' . $start->toDateString() . '-sd-' . $end->toDateString() . '.xls';

        return response()->streamDownload(function () use ($transactions, $kpi, $period, $statusText, $printedAt, $printedBy) {
            $out = fopen('php://output', 'w');

            fwrite($out, <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<?mso-application progid="Excel.Sheet"?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:o="urn:schemas-microsoft-com:office:office"
 xmlns:x="urn:schemas-microsoft-com:office:excel"
 xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:html="http://www.w3.org/TR/REC-html40">
 <Styles>
  <Style ss:ID="Default" ss:Name="Normal">
   <Alignment ss:Vertical="Center"/>
   <Borders/>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Color="#1C1917"/>
   <Interior/>
   <NumberFormat/>
   <Protection/>
  </Style>
  <Style ss:ID="BrandTitle">
   <Alignment ss:Horizontal="Left" ss:Vertical="Center" ss:Indent="1"/>
   <Font ss:FontName="Georgia" ss:Size="15" ss:Bold="1" ss:Color="#F3DFB5"/>
   <Interior ss:Color="#181512" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="BrandSubtitle">
   <Alignment ss:Horizontal="Left" ss:Vertical="Center" ss:Indent="1"/>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#E7E5E4"/>
   <Interior ss:Color="#292524" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="MetaBar">
   <Alignment ss:Horizontal="Left" ss:Vertical="Center" ss:Indent="1"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D6D3D1"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="9" ss:Color="#57534E"/>
   <Interior ss:Color="#F5F0E6" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="KpiLabel">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D6C49E"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D6C49E"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D6C49E"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="8.5" ss:Bold="1" ss:Color="#78350F"/>
   <Interior ss:Color="#FEF3C7" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="KpiCurrency">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D6C49E"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D6C49E"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D6C49E"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="12" ss:Bold="1" ss:Color="#181512"/>
   <Interior ss:Color="#FFFBEB" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="&quot;Rp &quot;#,##0"/>
  </Style>
  <Style ss:ID="KpiNights">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D6C49E"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D6C49E"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D6C49E"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="12" ss:Bold="1" ss:Color="#181512"/>
   <Interior ss:Color="#FFFBEB" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="#,##0&quot; Malam&quot;"/>
  </Style>
  <Style ss:ID="KpiCount">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D6C49E"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D6C49E"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D6C49E"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="12" ss:Bold="1" ss:Color="#181512"/>
   <Interior ss:Color="#FFFBEB" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="#,##0&quot; Reservasi&quot;"/>
  </Style>
  <Style ss:ID="TableHeader">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
   <Borders>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#181512"/>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#181512"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#3F3A34"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#3F3A34"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#F3DFB5"/>
   <Interior ss:Color="#181512" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="RowEvenCenter">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Color="#1C1917"/>
   <Interior ss:Color="#FFFFFF" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="RowOddCenter">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Color="#1C1917"/>
   <Interior ss:Color="#FAF8F5" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="RowEvenText">
   <Alignment ss:Horizontal="Left" ss:Vertical="Center" ss:WrapText="1"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Color="#1C1917"/>
   <Interior ss:Color="#FFFFFF" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="RowOddText">
   <Alignment ss:Horizontal="Left" ss:Vertical="Center" ss:WrapText="1"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Color="#1C1917"/>
   <Interior ss:Color="#FAF8F5" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="RowEvenNumber">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Color="#1C1917"/>
   <Interior ss:Color="#FFFFFF" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="#,##0"/>
  </Style>
  <Style ss:ID="RowOddNumber">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Color="#1C1917"/>
   <Interior ss:Color="#FAF8F5" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="#,##0"/>
  </Style>
  <Style ss:ID="RowEvenCurrency">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#1C1917"/>
   <Interior ss:Color="#FFFFFF" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="&quot;Rp &quot;#,##0"/>
  </Style>
  <Style ss:ID="RowOddCurrency">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#1C1917"/>
   <Interior ss:Color="#FAF8F5" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="&quot;Rp &quot;#,##0"/>
  </Style>
  <Style ss:ID="StatusSuccess">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="9.5" ss:Bold="1" ss:Color="#065F46"/>
   <Interior ss:Color="#ECFDF5" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="StatusWarning">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="9.5" ss:Bold="1" ss:Color="#92400E"/>
   <Interior ss:Color="#FFFBEB" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="StatusDanger">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="9.5" ss:Bold="1" ss:Color="#9F1239"/>
   <Interior ss:Color="#FFF1F2" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="StatusNeutral">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E7E5E4"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="9.5" ss:Bold="1" ss:Color="#44403C"/>
   <Interior ss:Color="#F5F5F4" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="TotalLabel">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#A8A29E"/>
    <Border ss:Position="Bottom" ss:LineStyle="Double" ss:Weight="3" ss:Color="#181512"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D6D3D1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D6D3D1"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#181512"/>
   <Interior ss:Color="#F5F0E6" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="TotalNumber">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#A8A29E"/>
    <Border ss:Position="Bottom" ss:LineStyle="Double" ss:Weight="3" ss:Color="#181512"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D6D3D1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D6D3D1"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#181512"/>
   <Interior ss:Color="#F5F0E6" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="#,##0"/>
  </Style>
  <Style ss:ID="TotalCurrency">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#A8A29E"/>
    <Border ss:Position="Bottom" ss:LineStyle="Double" ss:Weight="3" ss:Color="#181512"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D6D3D1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D6D3D1"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10.5" ss:Bold="1" ss:Color="#78350F"/>
   <Interior ss:Color="#FEF3C7" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="&quot;Rp &quot;#,##0"/>
  </Style>
 </Styles>
 <Worksheet ss:Name="Laporan Operasional">
  <Table>
   <Column ss:AutoFitWidth="0" ss:Width="38"/>
   <Column ss:AutoFitWidth="0" ss:Width="115"/>
   <Column ss:AutoFitWidth="0" ss:Width="165"/>
   <Column ss:AutoFitWidth="0" ss:Width="75"/>
   <Column ss:AutoFitWidth="0" ss:Width="155"/>
   <Column ss:AutoFitWidth="0" ss:Width="95"/>
   <Column ss:AutoFitWidth="0" ss:Width="95"/>
   <Column ss:AutoFitWidth="0" ss:Width="65"/>
   <Column ss:AutoFitWidth="0" ss:Width="130"/>
   <Column ss:AutoFitWidth="0" ss:Width="100"/>
   <Row ss:Height="28">
    <Cell ss:MergeAcross="9" ss:StyleID="BrandTitle"><Data ss:Type="String">SVARA HOTEL &amp; SUITES</Data></Cell>
   </Row>
   <Row ss:Height="21">
    <Cell ss:MergeAcross="9" ss:StyleID="BrandSubtitle"><Data ss:Type="String">LAPORAN PENDAPATAN &amp; OKUPANSI OPERASIONAL HOTEL</Data></Cell>
   </Row>
   <Row ss:Height="20">
    <Cell ss:MergeAcross="9" ss:StyleID="MetaBar"><Data ss:Type="String">{$this->xmlEscape("Periode Check-In: {$period}   |   Filter Status: {$statusText}   |   Dicetak: {$printedAt} oleh {$printedBy}")}</Data></Cell>
   </Row>
   <Row ss:Height="10"/>
   <Row ss:Height="19">
    <Cell ss:MergeAcross="3" ss:StyleID="KpiLabel"><Data ss:Type="String">TOTAL PENDAPATAN TERKONFIRMASI</Data></Cell>
    <Cell ss:Index="5" ss:MergeAcross="2" ss:StyleID="KpiLabel"><Data ss:Type="String">TOTAL MALAM TERJUAL</Data></Cell>
    <Cell ss:Index="8" ss:MergeAcross="2" ss:StyleID="KpiLabel"><Data ss:Type="String">TRANSAKSI TERKONFIRMASI</Data></Cell>
   </Row>
   <Row ss:Height="25">
    <Cell ss:MergeAcross="3" ss:StyleID="KpiCurrency"><Data ss:Type="Number">{$kpi['revenue']}</Data></Cell>
    <Cell ss:Index="5" ss:MergeAcross="2" ss:StyleID="KpiNights"><Data ss:Type="Number">{$kpi['nights']}</Data></Cell>
    <Cell ss:Index="8" ss:MergeAcross="2" ss:StyleID="KpiCount"><Data ss:Type="Number">{$kpi['transactions']}</Data></Cell>
   </Row>
   <Row ss:Height="12"/>
   <Row ss:Height="24">
    <Cell ss:StyleID="TableHeader"><Data ss:Type="String">No.</Data></Cell>
    <Cell ss:StyleID="TableHeader"><Data ss:Type="String">Kode Booking</Data></Cell>
    <Cell ss:StyleID="TableHeader"><Data ss:Type="String">Nama Tamu</Data></Cell>
    <Cell ss:StyleID="TableHeader"><Data ss:Type="String">No. Kamar</Data></Cell>
    <Cell ss:StyleID="TableHeader"><Data ss:Type="String">Tipe Kamar</Data></Cell>
    <Cell ss:StyleID="TableHeader"><Data ss:Type="String">Check-In</Data></Cell>
    <Cell ss:StyleID="TableHeader"><Data ss:Type="String">Check-Out</Data></Cell>
    <Cell ss:StyleID="TableHeader"><Data ss:Type="String">Malam</Data></Cell>
    <Cell ss:StyleID="TableHeader"><Data ss:Type="String">Total Harga</Data></Cell>
    <Cell ss:StyleID="TableHeader"><Data ss:Type="String">Status</Data></Cell>
   </Row>

XML);

            $startDataRow = 9;
            $rowCount = $transactions->count();

            if ($rowCount === 0) {
                fwrite($out, <<<XML
   <Row ss:Height="26">
    <Cell ss:MergeAcross="9" ss:StyleID="RowEvenCenter"><Data ss:Type="String">Tidak ada data transaksi pada rentang tanggal dan filter yang dipilih.</Data></Cell>
   </Row>
   <Row ss:Height="24">
    <Cell ss:MergeAcross="6" ss:StyleID="TotalLabel"><Data ss:Type="String">TOTAL RINCIAN TRANSAKSI (0 DATA)</Data></Cell>
    <Cell ss:Index="8" ss:StyleID="TotalNumber"><Data ss:Type="Number">0</Data></Cell>
    <Cell ss:StyleID="TotalCurrency"><Data ss:Type="Number">0</Data></Cell>
    <Cell ss:StyleID="TotalLabel"><Data ss:Type="String"></Data></Cell>
   </Row>

XML);
            } else {
                foreach ($transactions as $index => $r) {
                    $no = $index + 1;
                    $isOdd = $no % 2 === 1;
                    $centerStyle = $isOdd ? 'RowOddCenter' : 'RowEvenCenter';
                    $textStyle = $isOdd ? 'RowOddText' : 'RowEvenText';
                    $numStyle = $isOdd ? 'RowOddNumber' : 'RowEvenNumber';
                    $currStyle = $isOdd ? 'RowOddCurrency' : 'RowEvenCurrency';

                    $statusStyle = match ($r->status) {
                        'checked_in', 'checked_out' => 'StatusSuccess',
                        'confirmed' => 'StatusWarning',
                        'cancelled' => 'StatusDanger',
                        default => 'StatusNeutral',
                    };

                    $bookingCode = $this->xmlEscape($this->formulaSafe((string) $r->booking_code));
                    $guestName = $this->xmlEscape($this->formulaSafe((string) ($r->user?->name ?? '-')));
                    $roomNumber = $this->xmlEscape($this->formulaSafe((string) ($r->room?->room_number ?? '-')));
                    $roomTypeName = $this->xmlEscape($this->formulaSafe((string) ($r->room?->roomType?->name ?? '-')));
                    $checkIn = $r->check_in_date->format('d M Y');
                    $checkOut = $r->check_out_date->format('d M Y');
                    $nights = (int) $r->total_nights;
                    $totalPrice = (int) $r->total_price;
                    $statusLabel = $this->xmlEscape(self::STATUS_LABELS[$r->status] ?? $r->status);

                    fwrite($out, <<<XML
   <Row ss:Height="21">
    <Cell ss:StyleID="{$centerStyle}"><Data ss:Type="Number">{$no}</Data></Cell>
    <Cell ss:StyleID="{$centerStyle}"><Data ss:Type="String">{$bookingCode}</Data></Cell>
    <Cell ss:StyleID="{$textStyle}"><Data ss:Type="String">{$guestName}</Data></Cell>
    <Cell ss:StyleID="{$centerStyle}"><Data ss:Type="String">{$roomNumber}</Data></Cell>
    <Cell ss:StyleID="{$textStyle}"><Data ss:Type="String">{$roomTypeName}</Data></Cell>
    <Cell ss:StyleID="{$centerStyle}"><Data ss:Type="String">{$checkIn}</Data></Cell>
    <Cell ss:StyleID="{$centerStyle}"><Data ss:Type="String">{$checkOut}</Data></Cell>
    <Cell ss:StyleID="{$numStyle}"><Data ss:Type="Number">{$nights}</Data></Cell>
    <Cell ss:StyleID="{$currStyle}"><Data ss:Type="Number">{$totalPrice}</Data></Cell>
    <Cell ss:StyleID="{$statusStyle}"><Data ss:Type="String">{$statusLabel}</Data></Cell>
   </Row>

XML);
                }

                $endDataRow = $startDataRow + $rowCount - 1;
                fwrite($out, <<<XML
   <Row ss:Height="24">
    <Cell ss:MergeAcross="6" ss:StyleID="TotalLabel"><Data ss:Type="String">TOTAL RINCIAN TRANSAKSI ({$rowCount} DATA)</Data></Cell>
    <Cell ss:Index="8" ss:StyleID="TotalNumber" ss:Formula="=SUM(H{$startDataRow}:H{$endDataRow})"><Data ss:Type="Number">0</Data></Cell>
    <Cell ss:StyleID="TotalCurrency" ss:Formula="=SUM(I{$startDataRow}:I{$endDataRow})"><Data ss:Type="Number">0</Data></Cell>
    <Cell ss:StyleID="TotalLabel"><Data ss:Type="String"></Data></Cell>
   </Row>

XML);
            }

            fwrite($out, <<<XML
  </Table>
  <WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel">
   <PageSetup>
    <Layout x:Orientation="Landscape"/>
    <PageMargins x:Bottom="0.5" x:Left="0.4" x:Right="0.4" x:Top="0.5"/>
   </PageSetup>
   <FitToPage/>
   <Print>
    <FitWidth>1</FitWidth>
    <FitHeight>0</FitHeight>
   </Print>
   <FreezePanes/>
   <FrozenNoSplit/>
   <SplitHorizontal>8</SplitHorizontal>
   <TopRowBottomPane>8</TopRowBottomPane>
   <ActivePane>2</ActivePane>
  </WorksheetOptions>
 </Worksheet>
</Workbook>
XML);

            fclose($out);
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Validasi filter & isi nilai bawaan (30 hari terakhir sampai hari ini).
     *
     * @return array{0: Carbon, 1: Carbon, 2: ?string}
     */
    private function resolveFilters(Request $request): array
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['nullable', Rule::in(self::STATUSES)],
        ], [
            'end_date.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.',
        ], [
            'start_date' => 'tanggal mulai',
            'end_date' => 'tanggal akhir',
            'status' => 'status reservasi',
        ]);

        $end = ! empty($validated['end_date'])
            ? Carbon::parse($validated['end_date'])->startOfDay()
            : today();

        $start = ! empty($validated['start_date'])
            ? Carbon::parse($validated['start_date'])->startOfDay()
            : $end->copy()->subDays(29);

        // Bila hanya tanggal akhir yang diisi dan lebih awal dari bawaan, rapikan agar tetap valid
        if ($start->gt($end)) {
            $start = $end->copy();
        }

        return [$start, $end, $validated['status'] ?? null];
    }

    /**
     * Rentang tanggal memakai tanggal check-in sebagai acuan transaksi.
     */
    private function baseQuery(Carbon $start, Carbon $end, ?string $status = null): Builder
    {
        return Reservation::query()
            ->whereDate('check_in_date', '>=', $start->toDateString())
            ->whereDate('check_in_date', '<=', $end->toDateString())
            ->when($status, fn (Builder $q) => $q->where('status', $status));
    }

    /**
     * Cegah formula injection pada sel teks Excel.
     */
    private function formulaSafe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }

    private function xmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}