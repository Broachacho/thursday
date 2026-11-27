@extends('layouts.citizen')
@section('title','Ordinance Detail')
@section('content')
<a class="ordinance-back" href="{{ route('concerns.ordinances') }}"><span aria-hidden="true">←</span> Back to ordinances</a>

@php
  $cats = config('concerns.categories');
  $sections = $ordinance->sections ?? [];
  $summary = trim((string) $ordinance->summary);
  if ($summary === '') {
      $summary = trim((string) data_get($sections, '0.text', ''));
  }
  if ($summary === '') {
      $summary = 'No summary has been added for this ordinance.';
  }
@endphp

<article class="ordinance-document">
  <header class="ordinance-record-head">
    <h1>{{ $ordinance->number }}</h1>
    <div class="ordinance-record-meta">
      <span>Date Approved</span>
      <strong>{{ $ordinance->enacted_on?->format('j F Y') ?? 'Not recorded' }}</strong>
    </div>
  </header>

  <div class="ordinance-overview">
    <section class="ordinance-primary-details">
      <div class="ordinance-detail-label">Ordinance title</div>
      <h2>{{ $ordinance->title }}</h2>
      <dl class="ordinance-meta-list">
        <div><dt>Category</dt><dd>{{ $cats[$ordinance->category]['label'] ?? $ordinance->category }}</dd></div>
        <div><dt>Status</dt><dd>{{ $ordinance->status }}</dd></div>
        <div><dt>Fiscal year</dt><dd>{{ $ordinance->enacted_on?->format('Y') ?? 'Not recorded' }}</dd></div>
        <div><dt>Published by</dt><dd>{{ $ordinance->published_by ?: 'Not recorded' }}</dd></div>
      </dl>
    </section>

    <section class="ordinance-summary">
      <div class="ordinance-detail-label">Summary</div>
      <p>{{ \Illuminate\Support\Str::limit($summary, 380) }}</p>
      <a class="ordinance-download" href="{{ route('concerns.ordinance.download', $ordinance) }}">
        <span aria-hidden="true">↓</span> Download File
      </a>
    </section>
  </div>

  <div class="ordinance-demo-notice">
    View-only demo ordinance. This record is not legal advice.
  </div>

  <section class="ordinance-pdf-preview" aria-labelledby="ordinancePdfTitle">
    <div class="ordinance-pdf-heading">
      <h2 id="ordinancePdfTitle">Ordinance PDF</h2>
      <a class="btn primary" href="{{ route('ordinances.preview', $ordinance) }}" target="_blank" rel="noopener">Open PDF</a>
      @unless($fileAvailable)
        <span class="ordinance-preview-note">Preview generated from the saved ordinance text.</span>
      @endunless
    </div>
    <iframe
      class="ordinance-pdf-frame"
      src="{{ route('ordinances.preview', $ordinance) }}#toolbar=0&navpanes=0&view=FitH"
      title="PDF preview of {{ $ordinance->number }}"
      loading="lazy"
    ></iframe>
  </section>
</article>
@endsection
