{{-- One ordinance: its PDF preview, record details, keywords and matching concerns. --}}
@extends('layouts.staff')
@section('title', 'Ordinance Detail')
@section('crumb', 'Ordinance detail')

@section('content')
@php $cats = config('concerns.categories'); @endphp
<a class="back" href="{{ route('staff.ordinances.index') }}">← All ordinances</a>
<div class="page-head">
  <div><div class="eyebrow">{{ $ordinance->number }}</div><h1>{{ $ordinance->title }}</h1></div>
  <div class="row gap"><span class="badge {{ $ordinance->statusClass() }}">{{ $ordinance->status }}</span></div>
</div>
@if(str_starts_with($ordinance->number, 'Demo Ordinance'))
  <div class="callout amber mb"><b>Demo data</b>This text is sample content for testing, not an official municipal record.</div>
@endif

<div class="ordinance-show-grid">
  <div class="stack">
    <section class="card">
      <h2>Record details</h2>
      <div class="mt">
        <div class="kv"><span>Number</span><b>{{ $ordinance->number }}</b></div>
        <div class="kv"><span>Date enacted</span><b>{{ $ordinance->enacted_on ? $ordinance->enacted_on->format('j M Y') : 'Not yet enacted' }}</b></div>
        <div class="kv"><span>Fiscal year</span><b>{{ $ordinance->enacted_on?->format('Y') ?? 'Not recorded' }}</b></div>
        <div class="kv"><span>Published by</span><b>{{ $ordinance->published_by ?: 'Not recorded' }}</b></div>
        <div class="kv"><span>Status</span><b>{{ $ordinance->status }}</b></div>
        <div class="kv"><span>Category</span><b>{{ $cats[$ordinance->category]['label'] ?? $ordinance->category }}</b></div>
      </div>
    </section>

    <section class="card">
      <h2>Linked keywords</h2>
      <div class="chips mt">@foreach($ordinance->keywords as $k)<span class="chip">{{ $k }}</span>@endforeach</div>
    </section>

    <section class="card">
      <h2>Concerns that match</h2>
      <p class="muted small">{{ $linkedCount }} {{ \Illuminate\Support\Str::plural('concern', $linkedCount) }} matched to this ordinance.</p>
      @foreach($linked as $c)
        <div class="kv"><a href="{{ route('staff.concerns.show', $c->reference) }}">{{ $c->reference }}</a><span>{{ $c->barangay }}</span></div>
      @endforeach
    </section>

    <details class="card ordinance-review-log">
      <summary>Review log</summary>
      <ul class="timeline mt">
        @if($ordinance->enacted_on)<li><b>Enacted</b><span>{{ $ordinance->enacted_on->format('j M Y') }}</span></li>@endif
        <li><b>Added to the ordinance register</b><span>{{ $ordinance->created_at->format('j M Y') }}</span></li>
      </ul>
    </details>
  </div>

  <section class="card ordinance-pdf-card">
    <div class="ordinance-pdf-heading">
      <h2>{{ $fileAvailable ? 'Uploaded ordinance PDF' : 'Ordinance preview' }}</h2>
      <a class="btn small-btn" href="{{ route('ordinances.preview', $ordinance) }}" target="_blank" rel="noopener">Open PDF</a>
    </div>
    @unless($fileAvailable)
      <p class="muted small">No PDF is attached. This preview is generated from the saved ordinance text.</p>
    @endunless
    <iframe
      class="ordinance-pdf-frame"
      src="{{ route('ordinances.preview', $ordinance) }}#toolbar=0&navpanes=0&view=FitH"
      title="PDF preview of {{ $ordinance->number }}"
      loading="lazy"
    ></iframe>
  </section>
</div>
@endsection
