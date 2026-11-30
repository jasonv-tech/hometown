@extends('emails.layouts.master')

{{-- A block, not @php(...): Blade reads an inline @php up to the next @endphp. --}}
@php
    $due = $dueAt ? \App\Support\EmailDate::at($dueAt) : null;
@endphp
@section('title', $isOverdue ? 'Overdue task' : 'Task reminder')
@section('preheader', $due ? '“'.$taskTitle.'”'.($isOverdue ? ' was due ' : ' is due ').$due.'.' : '“'.$taskTitle.'”.')
@section('eyebrow', $isOverdue ? 'Overdue task' : 'Task reminder')

@section('body')
    <h1 style="margin:0 0 12px;font-size:24px;font-weight:700;letter-spacing:-0.01em;">{{ $taskTitle }}</h1>
    <p style="margin:0 0 12px;">Hi {{ $assigneeName }},</p>
    {{-- The title is the heading and the sentence says when; the details give the rest. --}}
    <p style="margin:0;">
        @if($due)
            {{ $isOverdue ? 'It was' : 'It’s' }} due <strong style="color:{{ $isOverdue ? '#dc2626' : '#0f172a' }};">{{ $due }}</strong>.
        @else
            It is on your list.
        @endif
    </p>
@endsection

@section('details')
    @php
        $priorityColors = [
            'urgent' => ['bg' => '#fef2f2', 'text' => '#dc2626'],
            'high'   => ['bg' => '#f5f5f5', 'text' => '#ea580c'],
            'normal' => ['bg' => '#eff6ff', 'text' => '#2563eb'],
            'low'    => ['bg' => '#f8fafc', 'text' => '#64748b'],
        ];
        $pc = $priorityColors[$priority] ?? $priorityColors['normal'];
    @endphp
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background:{{ $isOverdue ? '#fef2f2' : '#f5f5f5' }};border-radius:12px;border:1px solid {{ $isOverdue ? '#fecaca' : '#e5e5e5' }};margin-top:8px;">
        <tr>
            <td style="padding:20px;">
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr>
                        <td style="padding:0 0 8px;font-size:13px;color:#64748b;font-weight:500;">Priority</td>
                        <td style="padding:0 0 8px;font-size:13px;text-align:right;">
                            <span style="display:inline-block;background:{{ $pc['bg'] }};color:{{ $pc['text'] }};padding:2px 10px;border-radius:12px;font-size:12px;font-weight:600;">{{ ucfirst((string) $priority) }}</span>
                        </td>
                    </tr>
                    @if($relatedName)
                        <tr>
                            <td style="padding:0 0 0;font-size:13px;color:#64748b;font-weight:500;">Related to</td>
                            <td style="padding:0 0 0;font-size:13px;color:#0f172a;font-weight:600;text-align:right;">{{ $relatedName }}</td>
                        </tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>
@endsection

@section('cta_label', 'View task')
@section('cta_url', $viewUrl)

