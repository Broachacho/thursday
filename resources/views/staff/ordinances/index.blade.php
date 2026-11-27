{{-- Ordinance register: search, filters, the list, and a pop-up form to add a new ordinance. --}}
@extends('layouts.staff')
@section('title', 'Ordinance Management')
@section('crumb', 'Ordinance management')

@section('content')
@php $cats = config('concerns.categories'); @endphp
<div class="page-head">
  <div>
    <h1>Ordinance management</h1>
    <p>All SB members can upload ordinances and review system-generated recommendations across every category.</p>
  </div>
  <div class="row gap"><button class="btn primary" type="button" data-open="newOrd">+ New ordinance</button></div>
</div>

@if(\App\Models\Ordinance::where('number', 'like', 'Demo Ordinance%')->exists())
  <div class="callout amber mb"><b>Demo data</b>Ordinances named "Demo Ordinance" are sample text for testing. They are not official records of the municipality.</div>
@endif

<form class="filters card" method="GET" action="{{ route('staff.ordinances.index') }}">
  <div><label for="fq">Search</label><input type="search" id="fq" name="q" value="{{ $filters['q'] }}" placeholder="Number or title"></div>
  <div><label for="fy">Fiscal year</label>
    <select id="fy" name="fiscal_year"><option value="">All fiscal years</option>
      @foreach($fiscalYears as $year)<option value="{{ $year }}" @selected($filters['fiscal_year'] === (string) $year)>{{ $year }}</option>@endforeach
    </select></div>
  <div><label for="fp">SB member</label>
    <select id="fp" name="published_by"><option value="">All SB members</option>
      @foreach($publishers as $name)<option value="{{ $name }}" @selected($filters['published_by'] === $name)>{{ $name }}</option>@endforeach
    </select></div>
  <div><label for="fc">Category</label>
    <select id="fc" name="category"><option value="">All categories</option>
      @foreach($cats as $k => $c)@if($c['selectable'] ?? true)<option value="{{ $k }}" @selected($filters['category'] === $k)>{{ $c['label'] }}</option>@endif @endforeach
    </select></div>
  <div><label for="fs">Status</label>
    <select id="fs" name="status"><option value="">All statuses</option>
      @foreach(\App\Models\Ordinance::STATUSES as $s)<option @selected($filters['status'] === $s)>{{ $s }}</option>@endforeach
    </select></div>
  <div class="btns"><button class="btn primary" type="submit">Filter</button><a class="btn" href="{{ route('staff.ordinances.index') }}">Reset</a></div>
</form>

<section class="card flush mb">
  <div style="padding:16px 18px 6px"><h2>Ordinance register</h2><p class="muted small">Showing {{ $ordinances->count() }} of {{ $all }} ordinances</p></div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Ordinance no.</th><th>Title</th><th>Fiscal year</th><th>Published by</th><th>Category</th><th>Status</th></tr></thead>
      <tbody>
      @forelse($ordinances as $o)
        <tr class="clickable" data-href="{{ route('staff.ordinances.show', $o) }}"><td><b>{{ $o->number }}</b></td><td>{{ $o->title }}</td>
          <td>{{ $o->enacted_on?->format('Y') ?? 'Not recorded' }}</td><td>{{ $o->published_by ?: 'Not recorded' }}</td>
          <td><div class="chips"><span class="chip {{ $cats[$o->category]['cls'] ?? 'other' }}">{{ $cats[$o->category]['label'] ?? $o->category }}</span></div></td>
          <td><span class="badge {{ $o->statusClass() }}">{{ $o->status }}</span></td></tr>
      @empty
        <tr><td colspan="6" class="empty">No ordinances match your filters.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</section>

<section class="card">
  <h2>Keep text and keywords connected</h2>
  <p class="muted">Concerns are matched to ordinances using their category and these keywords. Add them when you create an ordinance. "Draft" ordinances are not used for matching.</p>
  <div class="chips">@foreach($keywords as $k)<span class="chip">{{ $k }}</span>@endforeach</div>
</section>
@endsection

@push('modals')
{{-- New ordinance pop-up (reopens by itself if something was not accepted) --}}
<div class="modal-back {{ $errors->hasAny(['number', 'title', 'enacted_on', 'published_by', 'category', 'status', 'keywords', 'file']) ? 'open' : '' }}" id="newOrd" role="dialog" aria-modal="true" aria-labelledby="nTitle">
  <form class="modal" method="POST" action="{{ route('staff.ordinances.store') }}" enctype="multipart/form-data">
    @csrf
    <div class="modal-head"><h2 id="nTitle">New ordinance</h2><button type="button" data-close aria-label="Close">×</button></div>
    <label for="nNo">Ordinance number *</label>
    <input type="text" id="nNo" name="number" value="{{ old('number') }}" maxlength="40" placeholder="e.g. Ordinance No. 2026-003" class="{{ $errors->has('number') ? 'invalid' : '' }}" @if($errors->has('number')) aria-invalid="true" aria-describedby="nNoError" @endif>
    @error('number')<div class="error show" id="nNoError" role="alert">{{ $message }}</div>@enderror

    <label for="nTitleIn">Title *</label>
    <textarea id="nTitleIn" class="ordinance-title-input {{ $errors->has('title') ? 'invalid' : '' }}" name="title" rows="3" maxlength="255" placeholder="Enter the full ordinance title" @if($errors->has('title')) aria-invalid="true" aria-describedby="nTitleError" @endif>{{ old('title') }}</textarea>
    @error('title')<div class="error show" id="nTitleError" role="alert">{{ $message }}</div>@enderror

    <label for="nEnacted">Date enacted (used for fiscal-year filters)</label>
    <input type="date" id="nEnacted" name="enacted_on" value="{{ old('enacted_on') }}" class="{{ $errors->has('enacted_on') ? 'invalid' : '' }}" @if($errors->has('enacted_on')) aria-invalid="true" aria-describedby="nEnactedError" @endif>
    @error('enacted_on')<div class="error show" id="nEnactedError" role="alert">{{ $message }}</div>@enderror

    <label for="nPublisher">Author / published by *</label>
    <select id="nPublisher" name="published_by" class="{{ $errors->has('published_by') ? 'invalid' : '' }}" @if($errors->has('published_by')) aria-invalid="true" aria-describedby="nPublisherError" @endif>
      <option value="">Select an SB member</option>
      @foreach($sbMembers as $member)
        <option value="{{ $member->id }}" @selected((string) old('published_by', auth()->id()) === (string) $member->id)>{{ $member->name }}</option>
      @endforeach
    </select>
    @error('published_by')<div class="error show" id="nPublisherError" role="alert">{{ $message }}</div>@enderror

    <label for="nCat">Category</label>
    <select id="nCat" name="category" class="{{ $errors->has('category') ? 'invalid' : '' }}" @if($errors->has('category')) aria-invalid="true" aria-describedby="nCatError" @endif>@foreach($cats as $k => $c)@if($c['selectable'] ?? true)<option value="{{ $k }}" @selected(old('category') === $k)>{{ $c['label'] }}</option>@endif @endforeach</select>
    @error('category')<div class="error show" id="nCatError" role="alert">{{ $message }}</div>@enderror

    <label for="nStatus">Status</label>
    <select id="nStatus" name="status" class="{{ $errors->has('status') ? 'invalid' : '' }}" @if($errors->has('status')) aria-invalid="true" aria-describedby="nStatusError" @endif>@foreach(\App\Models\Ordinance::STATUSES as $s)<option @selected(old('status') === $s)>{{ $s }}</option>@endforeach</select>
    @error('status')<div class="error show" id="nStatusError" role="alert">{{ $message }}</div>@enderror

    <label for="nKw">Keywords *</label>
    <input type="text" id="nKw" name="keywords" value="{{ old('keywords') }}" maxlength="500" placeholder="Separate with commas, e.g. noise, karaoke, loud" class="{{ $errors->has('keywords') ? 'invalid' : '' }}" @if($errors->has('keywords')) aria-invalid="true" aria-describedby="nKwError" @endif>
    @error('keywords')<div class="error show" id="nKwError" role="alert">{{ $message }}</div>@enderror

    <label for="nFile">Ordinance PDF</label>
    <input type="file" id="nFile" name="file" accept=".pdf,application/pdf" class="{{ $errors->has('file') ? 'invalid' : '' }}" @if($errors->has('file')) aria-invalid="true" aria-describedby="nFileError" @endif>
    @error('file')<div class="error show" id="nFileError" role="alert">{{ $message }}</div>@enderror
    <div class="modal-actions">
      <button class="btn" type="button" data-close>Cancel</button>
      <button class="btn primary" type="submit">Save ordinance</button>
    </div>
  </form>
</div>
@endpush
