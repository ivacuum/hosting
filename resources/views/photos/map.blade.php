@extends('photos.base')

@section('content')
<div
  id="photos_map"
  class="photo-map-container -mx-4 sm:mx-0 -mb-6"
  data-action="{{ fullUrl() }}"
  data-lat="{{ $lat }}"
  data-lon="{{ $lon }}"
  data-zoom="{{ $zoom }}"
  data-clusterize="{{ (int) $clusterize }}"
  data-cluster-size="{{ $clusterSize }}"
  data-cluster-max-zoom="{{ $clusterMaxZoom }}"
></div>
@endsection
