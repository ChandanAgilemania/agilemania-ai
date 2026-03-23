<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>@yield('title', 'Agilemania AI Report')</title>
    <style>
        @page {
            margin: 20mm 15mm 25mm 15mm;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: sans-serif;
            font-size: 11px;
            line-height: 1.5;
            color: #1a202c;
        }

        /* --- Header --- */
        .report-header {
            border-bottom: 3px solid #667eea;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .report-header table {
            width: 100%;
        }

        .brand-name {
            font-size: 20px;
            font-weight: bold;
            color: #667eea;
            letter-spacing: 1px;
        }

        .brand-tagline {
            font-size: 9px;
            color: #718096;
            margin-top: 2px;
        }

        .report-date {
            font-size: 9px;
            color: #718096;
            text-align: right;
            vertical-align: bottom;
        }

        /* --- Page Title --- */
        .page-title {
            font-size: 22px;
            font-weight: bold;
            color: #1a202c;
            margin-bottom: 5px;
        }

        .page-subtitle {
            font-size: 12px;
            color: #718096;
            margin-bottom: 20px;
        }

        /* --- Section Headers --- */
        .section-title {
            font-size: 15px;
            font-weight: bold;
            color: #667eea;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 5px;
            margin-top: 20px;
            margin-bottom: 12px;
        }

        .subsection-title {
            font-size: 13px;
            font-weight: bold;
            color: #1a202c;
            margin-top: 15px;
            margin-bottom: 8px;
        }

        /* --- Score Cards --- */
        .score-card-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .score-card-table td {
            width: 50%;
            padding: 5px;
            vertical-align: top;
        }

        .score-card {
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 12px;
            text-align: center;
            background-color: #f7fafc;
        }

        .score-label {
            font-size: 10px;
            color: #718096;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .score-value {
            font-size: 24px;
            font-weight: bold;
            color: #667eea;
        }

        .score-suffix {
            font-size: 12px;
            color: #718096;
        }

        /* --- Lists --- */
        .item-list {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        .item-list td {
            padding: 8px 10px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }

        .item-list tr:last-child td {
            border-bottom: none;
        }

        .item-code {
            font-weight: bold;
            color: #667eea;
            font-size: 10px;
            white-space: nowrap;
            width: 120px;
        }

        .item-description {
            color: #1a202c;
            font-size: 11px;
        }

        .item-meta {
            font-size: 9px;
            color: #718096;
            margin-top: 2px;
        }

        /* --- Badges --- */
        .badge {
            display: inline;
            padding: 2px 8px;
            border-radius: 3px;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .badge-success {
            background-color: #c6f6d5;
            color: #276749;
        }

        .badge-warning {
            background-color: #fefcbf;
            color: #975a16;
        }

        .badge-error {
            background-color: #fed7d7;
            color: #9b2c2c;
        }

        .badge-info {
            background-color: #bee3f8;
            color: #2a4365;
        }

        /* --- Bullet List --- */
        .bullet-list {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        .bullet-list td {
            padding: 4px 8px;
            vertical-align: top;
        }

        .bullet-marker {
            width: 15px;
            color: #667eea;
            font-weight: bold;
            font-size: 14px;
            text-align: center;
        }

        .bullet-text {
            color: #1a202c;
            font-size: 11px;
        }

        /* --- Roadmap / Timeline --- */
        .roadmap-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        .roadmap-table th {
            background-color: #667eea;
            color: #ffffff;
            padding: 8px 10px;
            font-size: 10px;
            text-align: left;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .roadmap-table td {
            padding: 8px 10px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 11px;
        }

        .roadmap-table tr:nth-child(even) td {
            background-color: #f7fafc;
        }

        /* --- Certification Cards --- */
        .cert-card {
            border: 1px solid #e2e8f0;
            border-left: 4px solid #667eea;
            padding: 10px 12px;
            margin-bottom: 10px;
            background-color: #f7fafc;
        }

        .cert-name {
            font-weight: bold;
            color: #1a202c;
            font-size: 12px;
        }

        .cert-provider {
            color: #718096;
            font-size: 10px;
            margin-top: 2px;
        }

        .cert-reason {
            color: #1a202c;
            font-size: 10px;
            margin-top: 4px;
        }

        /* --- Content Block --- */
        .content-block {
            background-color: #f7fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 15px;
            margin-bottom: 15px;
            font-size: 11px;
            line-height: 1.6;
        }

        .content-preformatted {
            white-space: pre-wrap;
            word-wrap: break-word;
            font-family: sans-serif;
            font-size: 10px;
            line-height: 1.5;
        }

        /* --- Footer --- */
        .report-footer {
            border-top: 1px solid #e2e8f0;
            padding-top: 8px;
            margin-top: 30px;
        }

        .report-footer table {
            width: 100%;
        }

        .footer-left {
            font-size: 8px;
            color: #718096;
        }

        .footer-right {
            font-size: 8px;
            color: #718096;
            text-align: right;
        }

        /* --- Utility --- */
        .text-muted {
            color: #718096;
        }

        .text-small {
            font-size: 9px;
        }

        .text-center {
            text-align: center;
        }

        .mt-10 {
            margin-top: 10px;
        }

        .mb-10 {
            margin-bottom: 10px;
        }

        .mb-20 {
            margin-bottom: 20px;
        }

        .page-break {
            page-break-before: always;
        }

        /* --- Divider --- */
        .divider {
            border: none;
            border-top: 1px solid #e2e8f0;
            margin: 15px 0;
        }
    </style>
</head>
<body>

    {{-- Header --}}
    <div class="report-header">
        <table>
            <tr>
                <td>
                    <div class="brand-name">AGILEMANIA AI</div>
                    <div class="brand-tagline">Career Intelligence Platform</div>
                </td>
                <td class="report-date">
                    Generated on {{ now()->format('F j, Y') }}<br/>
                    {{ now()->format('g:i A T') }}
                </td>
            </tr>
        </table>
    </div>

    {{-- Main Content --}}
    @yield('content')

    {{-- Footer --}}
    <div class="report-footer">
        <table>
            <tr>
                <td class="footer-left">
                    Agilemania AI &mdash; Confidential Report &mdash; For personal use only
                </td>
                <td class="footer-right">
                    Generated {{ now()->format('Y-m-d H:i T') }}
                </td>
            </tr>
        </table>
    </div>

</body>
</html>
