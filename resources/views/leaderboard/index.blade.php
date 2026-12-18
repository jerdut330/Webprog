@extends('layouts.app')

@section('title', __('Leaderboard').' · Offcut')

@section('content')
    <header class="offcut-page-header">
        <p class="offcut-eyebrow">{{ config('offcut.campus', 'BINUS University Alam Sutera') }}</p>
        <h1>{{ __('Leaderboard') }}</h1>
        <p>{{ __('See who’s giving materials a second life on campus. Ranked by total Eco Points.') }}</p>
    </header>

    <div class="row g-4 align-items-start">
        <div class="col-lg-6 align-self-start sticky-lg-top vstack gap-4 oc-leaderboard-side">
            <section class="card overflow-hidden ranking-panel" aria-labelledby="faculty-rankings">
                <h2 id="faculty-rankings" class="offcut-section-title">{{ __('Faculty rankings') }}</h2>
                <div class="table-responsive">
                    <table class="table ranking-table align-middle" aria-labelledby="faculty-rankings">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('Rank') }}</th>
                                <th scope="col">{{ __('Faculty') }}</th>
                                <th scope="col" class="text-end">{{ __('Eco Points') }}</th>
                                <th scope="col" class="text-end">{{ __('Materials Saved') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($faculties as $faculty)
                                <tr>
                                    <td><span class="ranking-position">{{ $loop->iteration }}</span></td>
                                    <th scope="row">{{ $faculty->name }}</th>
                                    <td class="text-end ranking-number">{{ number_format($faculty->eco_points) }}</td>
                                    <td class="text-end text-nowrap"><x-kilograms :weight="$faculty->materials_saved" /></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-body-secondary">{{ __('No faculties have joined yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card card-body impact-panel impact-panel-campus oc-mat" aria-labelledby="campus-totals">
                <h2 id="campus-totals" class="offcut-section-title mb-3">{{ __('Campus impact') }}</h2>
                <dl class="row row-cols-3 g-3 mb-0 impact-stats">
                    <x-impact-stat label="{{ __('Materials Saved') }}"><x-kilograms :weight="$campus['materials_saved']" /></x-impact-stat>
                    <x-impact-stat label="{{ __('Verified Handovers') }}">{{ number_format($campus['handovers']) }}</x-impact-stat>
                    <x-impact-stat label="{{ __('Remade projects') }}">{{ number_format($campus['projects']) }}</x-impact-stat>
                </dl>
            </section>

            <section class="card" aria-labelledby="how-points">
                <h2 id="how-points" class="card-header h5 mb-0">{{ __('How Eco Points work') }}</h2>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between gap-3">{{ __('Give an item away (verified handover)') }} <span class="badge text-bg-success align-self-center">+10</span></li>
                    <li class="list-group-item d-flex justify-content-between gap-3">{{ __('Receive an item') }} <span class="badge text-bg-success align-self-center">+3</span></li>
                    <li class="list-group-item d-flex justify-content-between gap-3">{{ __('Weight bonus for the giver, per kg saved') }} <span class="badge text-bg-success align-self-center">+5</span></li>
                    <li class="list-group-item d-flex justify-content-between gap-3">{{ __('Publish a Remade Post') }} <span class="badge text-bg-success align-self-center">+15</span></li>
                </ul>
            </section>
        </div>
        <div class="col-lg-6">
            <section class="card overflow-hidden ranking-panel" aria-labelledby="student-rankings">
                <h2 id="student-rankings" class="offcut-section-title">{{ __('Student rankings') }}</h2>
                <div class="table-responsive">
                    <table class="table ranking-table align-middle" aria-labelledby="student-rankings">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('Rank') }}</th>
                                <th scope="col">{{ __('Student') }}</th>
                                <th scope="col" class="text-end">{{ __('Eco Points') }}</th>
                                <th scope="col" class="text-end">{{ __('Materials Saved') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($students as $student)
                                <tr>
                                    <td><span class="ranking-position">{{ $students->firstItem() + $loop->index }}</span></td>
                                    <th scope="row">
                                        <a href="{{ route('profiles.show', $student) }}">{{ $student->name }}</a>
                                        <span class="d-block small fw-normal text-body-secondary">{{ $student->faculty->name }}</span>
                                    </th>
                                    <td class="text-end ranking-number">{{ number_format($student->eco_points) }}</td>
                                    <td class="text-end text-nowrap"><x-kilograms :weight="$student->materials_saved" /></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-body-secondary">{{ __('No students have joined yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $students->links() }}
            </section>
        </div>
    </div>
@endsection
