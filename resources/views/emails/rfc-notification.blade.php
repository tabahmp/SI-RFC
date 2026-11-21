@extends('emails.layout')

@section('konten')
<p>Yth. <strong>{{ $recipientName }}</strong>,</p>
<p>{{ $bodyMessage }}</p>

@if(!empty($rfcData))
<div class="info-box">
  <table>
    @if(!empty($rfcData['kode']))
    <tr><td>Kode RFC</td><td><strong>{{ $rfcData['kode'] }}</strong></td></tr>
    @endif
    @if(!empty($rfcData['opd']))
    <tr><td>OPD</td><td>{{ $rfcData['opd'] }}</td></tr>
    @endif
    @if(!empty($rfcData['kategori']))
    <tr><td>Kategori</td><td>{{ $rfcData['kategori'] }}</td></tr>
    @endif
    @if(!empty($rfcData['status']))
    <tr><td>Status Terkini</td><td>{{ $rfcData['status'] }}</td></tr>
    @endif
    @if(!empty($rfcData['urgensi']))
    <tr><td>Urgensi</td><td>{{ $rfcData['urgensi'] }}</td></tr>
    @endif
    @if(!empty($rfcData['target_sla']))
    <tr><td>Target SLA</td><td>{{ $rfcData['target_sla'] }}</td></tr>
    @endif
    @if(!empty($rfcData['tanggal']))
    <tr><td>Tanggal Pembaruan</td><td>{{ $rfcData['tanggal'] }}</td></tr>
    @endif
  </table>
</div>
@endif

@if(!empty($rfcData['catatan']))
<div style="background: #FFFBEB; border: 1px solid #FDE68A; border-left: 4px solid #F59E0B; border-radius: 6px; padding: 14px 16px; margin: 16px 0;">
  <div style="font-size: 12px; font-weight: 700; color: #B45309; margin-bottom: 4px;">Catatan</div>
  <div style="font-size: 13px; color: #78350F; line-height: 1.6;">{{ $rfcData['catatan'] }}</div>
</div>
@endif

@if(!empty($actionUrl))
<p>Silakan buka halaman permohonan untuk melihat detail dan tindak lanjut.</p>
<p><a href="{{ $actionUrl }}" class="btn">{{ $actionText ?? 'Buka Workspace RFC' }}</a></p>
@endif
@endsection
