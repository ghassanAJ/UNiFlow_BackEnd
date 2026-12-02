@extends('dashboard.layout')

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('dashboard.nav_announcements') }}</h1>
        <p>{{ __('dashboard.announcements_lead') }}</p>
    </div>
    <a class="btn" href="{{ route('dashboard.announcements.create') }}">{{ __('dashboard.new_announcement') }}</a>
</div>
<section class="card">
    <table>
        <thead><tr><th>{{ __('dashboard.title_field') }}</th><th>{{ __('dashboard.publish_time') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($announcements as $announcement)
            <tr>
                <td>
                    <b>{{ $announcement->title }}</b>
                    <div class="sub">{{ \Illuminate\Support\Str::limit($announcement->description, 90) }}</div>
                </td>
                <td>{{ $announcement->published_at?->format('Y-m-d H:i') }}</td>
                <td class="actions">
                    <a class="btn-soft small" href="{{ route('dashboard.announcements.edit', $announcement) }}">{{ __('dashboard.edit') }}</a>
                    <form method="POST" action="{{ route('dashboard.announcements.destroy', $announcement) }}" onsubmit="return confirm(@json(__('dashboard.confirm_delete_announcement')))">
                        @csrf @method('DELETE')
                        <button class="btn-danger small" type="submit">{{ __('dashboard.delete') }}</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="3" class="empty">{{ __('dashboard.no_announcements') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</section>
@endsection
