<x-layout :title="__('Part 2 · Group setup')">
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="{{ route('participant.home') }}">
            <span class="brand-plate" aria-hidden="true">
                <img class="brand-mark" src="{{ asset('brand/blue-a.png') }}" alt="" width="28" height="28">
                <img class="brand-wordmark" src="{{ asset('brand/wordmark.png') }}" alt="">
            </span>
            <span class="brand-meta">
                <span class="visually-hidden">TALMA</span>
                <span class="brand-tag">English for Change</span>
            </span>
        </a>
        <div class="topbar-end">
            <span class="who">{{ $participant->name }}</span>
            <a class="topbar-link" href="{{ route('participant.home') }}">{{ __('All parts') }}</a>
        </div>
    </div>
</header>

<main class="page">
    <p class="eyebrow">{{ __('Part 2') }}</p>
    <h1>{{ __('Set up your group') }}</h1>
    <p class="intro">{{ __('Choose who leads this group, then add the other members. Answers on the next pages are shared for the whole group.') }}</p>

    @unless ($promptsReady)
        <div class="toast" role="alert">{{ __('Part 2 prompts are not ready yet.') }}</div>
    @endunless

    @if ($staff->isEmpty())
        <div class="toast" role="alert">{{ __('No staff members are available yet. Ask an organizer to add the list.') }}</div>
    @else
        <form method="post" action="{{ route('part2.setup.store') }}" class="part2-setup">
            @csrf

            <fieldset class="setup-block">
                <legend>{{ __('Group leader') }}</legend>
                <p class="setup-hint">{{ __('Pick one person from the staff list.') }}</p>
                <div class="staff-list" role="radiogroup" aria-label="{{ __('Group leader') }}">
                    @foreach ($staff as $person)
                        <label class="staff-row">
                            <input type="radio"
                                   name="leader_id"
                                   value="{{ $person->id }}"
                                   @checked((int) old('leader_id', $group?->leader_staff_member_id) === $person->id)
                                   required>
                            <span>{{ $person->name }}</span>
                        </label>
                    @endforeach
                </div>
                @error('leader_id')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </fieldset>

            <fieldset class="setup-block">
                <legend>{{ __('Group members') }}</legend>
                <p class="setup-hint">{{ __('Add everyone else in the group. The leader does not need to be checked again.') }}</p>
                <div class="staff-list">
                    @foreach ($staff as $person)
                        <label class="staff-row">
                            <input type="checkbox"
                                   name="member_ids[]"
                                   value="{{ $person->id }}"
                                   @checked(in_array($person->id, old('member_ids', $selectedMemberIds), true))>
                            <span>{{ $person->name }}</span>
                        </label>
                    @endforeach
                </div>
                @error('member_ids')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </fieldset>

            <footer class="pager">
                <a class="btn btn-secondary" href="{{ route('participant.home') }}">{{ __('Back') }}</a>
                <button class="btn btn-primary" type="submit" @disabled(! $promptsReady)>{{ __('Continue') }}</button>
            </footer>
        </form>
    @endif
</main>
</x-layout>
