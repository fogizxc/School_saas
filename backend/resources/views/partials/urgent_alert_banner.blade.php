@if($urgentAlert = \App\Helpers\Qs::getActiveUrgentAnnouncement())
    <div class="alert alert-danger border-0 d-flex align-items-center justify-content-between p-3 mb-4 shadow-sm" style="background: #4E0D1B; color: #FAF6F0; border-radius: 12px; border-left: 4px solid #D5AF62;">
        <div class="d-flex align-items-center">
            <div class="mr-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; min-width: 40px; border-radius: 8px; background: rgba(255,255,255,0.12);">
                <i class="icon-warning22 text-white font-size-lg"></i>
            </div>
            <div>
                <span class="badge badge-warning text-dark font-weight-bold px-2 py-1 mr-2" style="font-size: 10px; border-radius: 4px;">HEAD OF SCHOOL DIRECTIVE</span>
                <strong class="font-weight-semibold text-white mr-2">{{ $urgentAlert->title }}</strong>
                <span class="text-white opacity-90 font-size-sm">{{ $urgentAlert->message }}</span>
            </div>
        </div>
        <button type="button" class="close text-white opacity-75" data-dismiss="alert" style="outline: none;"><span>&times;</span></button>
    </div>
@endif
