{{-- Dompdf não suporta object-fit; o crop é feito via background-size: cover
     num box fixo 50x50 — as mesmas dimensões da imagem estática (img-left.png,
     100x100 renderizada a 50px). --}}
@if($report->farm?->photo?->url)
    <div style="width: 50px; height: 50px; background-image: url('{{ $report->farm->photo->url }}'); background-size: cover; background-position: center; background-repeat: no-repeat; display: inline-block;"></div>
@else
    <img src="{{ public_path('images/img-left.png') }}" style="width: 50px; height: 50px;">
@endif
