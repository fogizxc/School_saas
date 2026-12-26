<!-- Theme JS files -->
<script src="{{ asset('global_assets/js/plugins/extensions/jquery_ui/interactions.min.js') }} "></script>
<script src="{{ asset('global_assets/js/plugins/forms/selects/select2.min.js') }} "></script>

{{--Forms--}}
<script src="{{ asset('global_assets/js/plugins/forms/wizards/steps.min.js') }}"></script>
<script src="{{ asset('global_assets/js/plugins/forms/styling/uniform.min.js') }}"></script>
<script src="{{ asset('global_assets/js/plugins/forms/inputs/inputmask.js') }}"></script>
<script src="{{ asset('global_assets/js/plugins/forms/validation/validate.min.js') }}"></script>
<script src="{{ asset('global_assets/js/plugins/extensions/cookie.js') }}"></script>

{{--Notify--}}
<script type="text/javascript" src="{{ asset('global_assets/js/plugins/notifications/sweet_alert2.min.js') }}"></script>
<script type="text/javascript" src="{{ asset('global_assets/js/plugins/notifications/pnotify.min.js') }}"></script>

{{--DataTables--}}
<script src="{{ asset('global_assets/js/plugins/tables/datatables/datatables.min.js') }}"></script>
<script src="{{ asset('global_assets/js/plugins/tables/datatables/extensions/jszip/jszip.min.js') }}"></script>
<script src="{{ asset('global_assets/js/plugins/tables/datatables/extensions/pdfmake/pdfmake.min.js') }}"></script>
<script src="{{ asset('global_assets/js/plugins/tables/datatables/extensions/pdfmake/vfs_fonts.min.js') }}"></script>
<script src="{{ asset('global_assets/js/plugins/tables/datatables/extensions/buttons.min.js') }}"></script>

{{--Date Pickers--}}
<script src="{{ asset('global_assets/js/plugins/ui/moment/moment.min.js') }}"></script>
<script src="{{ asset('global_assets/js/plugins/pickers/bootstrap-datepicker.min.js') }}"></script>
<script src="{{ asset('global_assets/js/plugins/pickers/pickadate/legacy.js') }}"></script>

{{--Uploaders--}}
<script src="{{ asset('global_assets/js/plugins/uploaders/fileinput/fileinput.min.js') }}"></script>

{{--Calendar--}}
<script src="{{ asset('global_assets/js/plugins/ui/fullcalendar/fullcalendar.min.js') }}"></script>


<script src=" {{ asset('assets/js/app.js') }} "></script>
<script src="{{ asset('global_assets/js/demo_pages/form_wizard.js') }}"></script>
<script src="{{ asset('global_assets/js/demo_pages/form_select2.js') }}"></script>
<script src="{{ asset('global_assets/js/demo_pages/datatables_extension_buttons_html5.js') }}"></script>
<script src="{{ asset('global_assets/js/demo_pages/uploader_bootstrap.js') }}"></script>
<script src="{{ asset('global_assets/js/demo_pages/fullcalendar_basic.js') }}"></script>

<!-- /theme JS files -->

<script src="{{ asset('assets/js/custom.js') }}?v={{ filemtime(public_path('assets/js/custom.js')) }}"></script>

@include('partials.js.custom_js')

<script>
    if ('serviceWorker' in navigator) {
        if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
            // Unregister any active Service Workers on localhost to avoid hijacking local dev requests
            navigator.serviceWorker.getRegistrations().then(function(registrations) {
                for (var registration of registrations) {
                    registration.unregister();
                }
            });
            if (window.caches) {
                caches.keys().then(function(names) {
                    for (var name of names) caches.delete(name);
                });
            }
        } else {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('/sw.js').then(function(reg) {
                    window.lumoraSwRegistration = reg;
                }).catch(function(err) {
                    // Fail silently
                });
            });
        }
    }

    window.lumoraSavePushSubscription = function(subscription) {
        if (!subscription) return Promise.resolve(null);
        const json = subscription.toJSON ? subscription.toJSON() : subscription;
        return fetch('{{ route("push.subscribe") }}', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(json)
        }).then(r => r.json());
    };

    @if(Auth::check())
    (function () {
        var rtConfig = @json(\App\Services\RealtimeSyncService::clientConfig(Auth::user(), 'web'));
        if (!rtConfig || !rtConfig.enabled || !rtConfig.ws_url || !('WebSocket' in window)) {
            return;
        }
        var ws, retryMs = 1500;
        function connectLumoraSocket() {
            try {
                ws = new WebSocket(rtConfig.ws_url);
                ws.onmessage = function (ev) {
                    try {
                        var pkt = JSON.parse(ev.data);
                        if (pkt.event === 'pusher:connection_established') {
                            var sockData = JSON.parse(pkt.data || '{}');
                            var socketId = sockData.socket_id;
                            (rtConfig.channels || []).forEach(function (channelName) {
                                fetch(rtConfig.auth_endpoint, {
                                    method: 'POST',
                                    credentials: 'same-origin',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                        'Accept': 'application/json'
                                    },
                                    body: JSON.stringify({ socket_id: socketId, channel_name: channelName })
                                })
                                .then(function (r) { return r.json(); })
                                .then(function (authData) {
                                    if (authData && authData.auth && ws.readyState === 1) {
                                        ws.send(JSON.stringify({
                                            event: 'pusher:subscribe',
                                            data: { auth: authData.auth, channel: channelName }
                                        }));
                                    }
                                }).catch(function () {});
                            });
                        } else if (pkt.event === 'campus.updated') {
                            var detail = typeof pkt.data === 'string' ? JSON.parse(pkt.data) : (pkt.data || {});
                            window.dispatchEvent(new CustomEvent('lumora:realtime', { detail: detail }));
                        }
                    } catch (e) {}
                };
                ws.onclose = function () {
                    setTimeout(connectLumoraSocket, Math.min(retryMs, 15000));
                    retryMs = Math.min(retryMs * 1.5, 15000);
                };
            } catch (e) {}
        }
        connectLumoraSocket();
    })();
    @endif
</script>
