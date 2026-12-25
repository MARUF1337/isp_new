@extends('layouts.app')
@section('content')
<style>
.um{max-width:90rem;margin:auto}.um h1{font-size:1.55rem;font-weight:700;margin-bottom:1rem}.um h2,.um legend{font-size:1rem;font-weight:650;margin-bottom:.75rem}.um section{border:1px solid #64748b55;border-radius:1rem;padding:1.25rem;margin-bottom:1rem}.um .bar{display:flex;align-items:center;flex-wrap:wrap;gap:.65rem;margin:.75rem 0}.um .grid-fields{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,13rem),1fr));gap:1rem}.um label{display:block;font-size:.875rem}.um input:not([type=checkbox]),.um select,.um textarea{border:1px solid #64748b88;background:Canvas;color:CanvasText;border-radius:.45rem;padding:.48rem .65rem;max-width:100%}.dark .um{color-scheme:dark}.um label input:not([type=checkbox]),.um label select{display:block;width:100%;margin-top:.25rem}.um button,.um .btn{border:1px solid #64748b66;border-radius:.5rem;padding:.45rem .8rem;font-weight:550}.um .primary{background:#03687a;color:white}.um table{width:100%;font-size:.875rem;border-collapse:collapse}.um th,.um td{text-align:left;padding:.7rem;border-bottom:1px solid #64748b44}.um th{color:#64829b}.um .scroll{overflow:auto}.um a:not(.btn){color:#0891b2}.um summary{cursor:pointer;font-weight:600}.um .tab{padding:.38rem .65rem;background:#64748b18;border-radius:.5rem}
</style>
<div class="um">@yield('manager')</div>
@endsection
