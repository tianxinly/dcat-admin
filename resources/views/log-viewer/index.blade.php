<div class="row">
    <div class="col-md-10">
        <div class="box box-primary">
            <div class="box-header with-border">
                <button type="button" data-action="refresh" class="btn btn-primary btn-sm log-refresh">
                    <i class="fa fa-refresh"></i> {{ trans('admin.refresh') }}
                </button>
                <div class="pull-right">
                    <div class="btn-group">
                        @if ($prevUrl)
                            <a href="{{ $prevUrl }}" class="btn btn-default btn-sm"><i class="fa fa-chevron-left"></i></a>
                        @endif
                        @if ($nextUrl)
                            <a href="{{ $nextUrl }}" class="btn btn-default btn-sm"><i class="fa fa-chevron-right"></i></a>
                        @endif
                    </div>
                </div>
            </div>
            <div class="box-body no-padding">
                @if (empty($logFiles))
                    <div style="padding: 10px;">
                        <div class="alert alert-warning" style="margin-bottom: 0;">{{ trans('log_viewer.no_files') }}</div>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                            <tr>
                                <th>{{ trans('log_viewer.level') }}</th>
                                <th>{{ trans('log_viewer.env') }}</th>
                                <th>{{ trans('log_viewer.date') }}</th>
                                <th>{{ trans('log_viewer.message') }}</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($logs as $index => $log)
                                <tr>
                                    <td class="text-white">
                                        @php($levelColor = \Dcat\Admin\LogViewer\LogViewer::$levelColors[$log['level']] ?? 'secondary')
                                        <span class="label bg-{{ $levelColor }}">{{ $log['level'] }}</span>
                                    </td>
                                    <td style="width: 50px"><strong>{{ $log['env'] }}</strong></td>
                                    <td style="width:120px;">{{ $log['time'] }}</td>
                                    <td><code style="word-break: break-all;">{{ $log['info'] }}</code></td>
                                    <td>
                                        @if(!empty($log['trace']))
                                            <i class="fa fa-info"></i>
                                            <button class="btn btn-primary btn-xs" data-toggle="collapse" data-target=".trace-{{$index}}"> Exception </button>
                                        @endif
                                    </td>
                                </tr>
                                @if (!empty($log['trace']))
                                    <tr class="collapse trace-{{$index}}">
                                        <td colspan="5">
                                            <div style="white-space: pre-wrap;background: #333;color: #fff; padding: 10px;">{{ $log['trace'] }}</div>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="box box-solid">
            <div class="box-header with-border">
                <h3 class="box-title">{{ trans('log_viewer.file_list') }}</h3>
            </div>
            <div class="box-body no-padding">
                <ul class="nav nav-pills nav-stacked" style="flex-direction: column;">
                    @foreach($logFiles as $logFile)
                        <li class="{{ $logFile === $fileName?'active':'' }}" style="margin-top: 3px">
                            <a href="{{ admin_route('log-viewer.file',['file' => $logFile]) }}">
                                <i class="fa fa-{{ ($logFile === $fileName) ? 'folder-open' : 'folder' }}"></i> {{ $logFile }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
        <div class="box box-solid">
            <div class="box-header with-border">
                <h3 class="box-title">{{ trans('log_viewer.file_info') }}</h3>
            </div>
            <div class="box-body no-padding">
                <ul class="nav nav-pills nav-stacked" style="flex-direction: column;">
                    <li class="mt-1">
                        <a>{{ trans('log_viewer.size') .' : '.$size }}</a>
                    </li>
                    <li class="mt-1">
                        <a>{{ trans('log_viewer.updated_at') .' : '. $updatedAt }}</a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
