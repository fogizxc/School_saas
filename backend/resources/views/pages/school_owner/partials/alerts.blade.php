{{-- Standardized Executive Notifications & Validation Errors --}}
@if(session('flash_success'))
    <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="border-radius: 10px; background: #F0FDF4; border-color: #22C55E; color: #15803D;">
        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        <span class="font-weight-bold"><i class="icon-checkmark-circle mr-1"></i> Success:</span> {{ session('flash_success') }}
    </div>
@endif

@if(session('flash_danger'))
    <div class="alert alert-danger alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="border-radius: 10px; background: #FEF2F2; border-color: #EF4444; color: #B91C1C;">
        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        <span class="font-weight-bold"><i class="icon-cancel-circle2 mr-1"></i> Alert:</span> {{ session('flash_danger') }}
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="border-radius: 10px; background: #FEF2F2; border-color: #EF4444; color: #B91C1C;">
        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        <span class="font-weight-bold"><i class="icon-cross2 mr-1"></i> Please check the highlighted fields:</span>
        <ul class="mb-0 mt-1 pl-3">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif
