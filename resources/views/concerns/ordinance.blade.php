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

  <div class="ordinance-sections">
    <h2>Full ordinance text</h2>
    @forelse($sections as $section)
      <section>
        <h2>{{ $section['title'] ?? 'Section '.$section['n'] }}</h2>
        <p>{{ $section['text'] ?? '' }}</p>
      </section>
    @empty
      <section>
        <h2>Ordinance text</h2>
        <p>No text has been added for this ordinance.</p>
      </section>
    @endforelse
  </div>
</article>
@endsection
