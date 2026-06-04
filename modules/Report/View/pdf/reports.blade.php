@extends('shared::pdf.layouts.base')

@section('title', 'Relatório de Colheita')

@section('css')
    <style>
        @font-face {
            font-family: 'Inter';
            src: url('/public/fonts/inter/Inter_18pt-Regular.ttf') format('truetype');
            font-weight: normal;
            font-style: normal;
        }

        @font-face {
            font-family: 'Inter';
            src: url('/public/fonts/inter/Inter_18pt-Light.ttf') format('truetype');
            font-weight: light;
            font-style: normal;
        }

        @font-face {
            font-family: 'Inter';
            src: url('/public/fonts/inter/Inter_18pt-Bold.ttf') format('truetype');
            font-weight: bold;
            font-style: normal;
        }

        @font-face {
            font-family: 'Inter';
            src: url('/public/fonts/inter/Inter_18pt-Italic.ttf') format('truetype');
            font-weight: normal;
            font-style: italic;
        }

        @font-face {
            font-family: 'Inter';
            src: url('/public/fonts/inter/Inter_18pt-BoldItalic.ttf') format('truetype');
            font-weight: bold;
            font-style: italic;
        }

        body {
            font-family: 'Inter', sans-serif !important;
        }

        .table > thead.thead-dark > tr > th {
            background-color: #47523F;
        }

        .table.table-striped tbody tr:nth-of-type(odd) {
            color: #354334;
            background-color: #F7FFF2;
        }

        .table.table-striped tbody tr:nth-of-type(even) {
            color: #354334;
            background-color: #EBF5E5;
        }

        .table.table-bordered th,
        .table.table-bordered td {
            border-color: #F7FFF2;
        }

        table.table-bordered > thead > tr > th {
            border-color: #F7FFF2 !important;
        }

        .table th,
        .table td {
            text-align: center;
            vertical-align: middle;
        }
    </style>
@endsection

@section('content')
    @include('report::pdf.pages.cover')
    @include('report::pdf.pages.main')
@endsection
