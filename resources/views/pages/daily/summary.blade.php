@extends('layouts.base')

@section('title', '週次・月次レポート')

@section('main_button')
<div class="d-flex">
    <div class="btn-group btn-group-sm">
        <a href="{{ route('daily.summary', ['type' => 'week']) }}" @class(['btn btn-outline-primary', 'active' => $type != 'month'])>週次レポート</a>
        <a href="{{ route('daily.summary', ['type' => 'month']) }}" @class(['btn btn-outline-primary', 'active' => $type == 'month'])>月次レポート</a>
    </div>
</div>
@endsection

@section('content')
    <div class="py-3 h-90 container-fluid">
        <!-- ユーザー・日付選択　スマホ・タブレット表示 -->
        <div class="row d-xl-none">
            <div class="col px-0 pe-md-3">
                <div class="card shadow mb-2">
                    <div class="card-body d-flex flex-column flex-sm-row gap-2">
                        <select name="summary_dept"  id="d_select_dept_sm" class="form-select form-select-sm border-primary bg-white fw-bold w-100" style="width: 180px;">
                            <option value="0">部署選択</option>
                            @foreach($departments as $department)
                            <option value="{{ $department->id }}" {{ $summary_user->department_id == $department->id ? 'selected' : null }}>{{ $department->alias }}</option>
                            @endforeach
                        </select>
                        <select name="summary_user" class="form-select form-select-sm border-primary bg-white fw-bold w-100" style="width: 180px;">
                            <option value="0">ユーザー選択</option>
                            @foreach($users as $user)
                            <option value="{{ $user->id }}" class="d_select_user dept{{ $user->department_id }}" {{ $summary_user->id == $user->id ? 'selected' : null }}>{{ $user->full_name }}</option>
                            @endforeach
                        </select>
                        @if($type != 'month')
                            <input type="hidden" name="summary_type" value="week">
                            <input type="text" name="summary_date" value="{{ $summary_date_value ?? null }}" class="form-control form-control-sm border-primary bg-white d-week">
                        @else
                            <input type="hidden" name="summary_type" value="month">
                            <input type="text" name="summary_date" value="{{ $summary_date_value ?? null }}" class="form-control form-control-sm border-primary bg-white d-month">
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <!-- グラフ　スマホ表示 -->
        <div class="row d-md-none">
            <div class="col-12 px-0">
                <div class="card shadow mb-3">
                    <div class="card-body">
                        <div class="fw-bold">
                            <span>{{ $summary_user->full_name }}</span>
                            {{-- 部署が無いときは表示だけを未設定にする --}}
                            <span class="ms-2">{{ $summary_user?->department?->alias ?? '部署未設定' }}</span>
                            <div class="fs-5">{{ $summary_date[0] }}～{{ $summary_date[1] }}</div>
                        </div>
                        @if(!isset($result))
                            <div class="col-12 d-md-none d-flex justify-content-center" style="max-height: 200px;">
                                <canvas id="summary_chart_sm"></canvas>
                            </div>
                            <ul class="overflow-y-auto mt-3 px-3" style="max-height: 300px;">
                                @foreach($labels as $key => $label)
                                <li @class(['px-1 py-3 fw-bold d-flex justify-content-between border-bottom', 'border-top' => $loop->first])>
                                    <i class="bi bi-square-fill pe-2" style="color: {{ $colors[$key] }};"></i>
                                    <div>{{ $label }}</div>
                                    <div>{{ $data[$key] }}%</div>
                                </li>
                                @endforeach                        
                            </ul>
                        @else
                        <div class="my-3 text-center">{{ $result }}</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        
        <!-- グラフ web・タブレット表示 -->
        <div class="row mb-3 h-60 d-none d-md-flex">
            <div class="col col-xl-8 col-ox-9 h-100 ps-0">
                <div class="card shadow h-100">
                    <div class="card-body">
                        <div class="row h-100">
                            <div class="fw-bold mb-3">
                                <span class="ms-2">{{ $summary_user->full_name }}</span>
                                {{-- 部署名の本体も null 安全にしておく --}}
                                <span class="ms-2">{{ $summary_user?->department?->department ?? '部署未設定' }}</span>
                                <span class="ms-5 fs-5">{{ $summary_date[0] }}～{{ $summary_date[1] }}</span>
                            </div>
                            @if(!isset($result))
                                <div class="col-12 col-md-5 h-80 d-flex justify-content-center align-items-center">
                                    <canvas id="summary_chart"></canvas>
                                </div>
                                <ul class="col-12 col-md-7 overflow-y-auto pe-4 h-80">
                                    @foreach($labels as $key => $label)
                                    <li @class(['px-3 px-lg-5 py-3 fw-bold d-flex border-bottom', 'border-top' => $loop->first])>
                                        <div><i class="bi bi-square-fill pe-3" style="color: {{ $colors[$key] }};"></i></div>
                                        <div>
                                            {{ $label }}
                                            <div>{{ $time[$key] }}<span class="ms-2">({{ $data[$key] }}%)</span></div>
                                        </div>
                                    </li>
                                    @endforeach                        
                                </ul>
                            @else
                                <div class="col-12 text-center fw-bold fs-5">{{ $result }}</div>
                            @endif
                        </div>
                    </div>                    
                </div>
            </div>
            <!-- ユーザー・日付選択　web表示 -->
            <div class="col-xl-4 col-ox-3 h-100 d-none d-xl-block">
                <div class="card shadow h-100">
                    <div class="card-body d-flex flex-column align-items-center">
                        <form action="{{ route('daily.summary') }}" mehtod="GET" id="summary_form">
                            <select name="summary_dept"  id="d_select_dept" class="d_select_dept form-select form-select-sm border-primary bg-white fw-bold w-100 mb-2" style="width: 180px;">
                                <option value="0">部署選択</option>
                                @foreach($departments as $department)
                                <option value="{{ $department->id }}" {{ $summary_user->department_id == $department->id ? 'selected' : null }}>{{ $department->alias }}</option>
                                @endforeach
                            </select>
                            <select name="summary_user" class="form-select form-select-sm border-primary bg-white fw-bold w-100 mb-2" style="width: 180px;">
                                <option value="0">ユーザー選択</option>
                                @foreach($users as $user)
                                <option value="{{ $user->id }}" class="d_select_user dept{{ $user->department_id }}" {{ $summary_user->id == $user->id ? 'selected' : null }}>{{ $user->full_name }}</option>
                                @endforeach
                            </select>

                            @if($type != 'month')
                                <input type="hidden" name="summary_type" value="week">
                                <input type="text" name="summary_date" value="{{ $summary_date_value ?? null }}" class="form-control form-control-sm border-primary bg-white d-inline-week">
                            @else
                                <input type="hidden" name="summary_type" value="month">
                                <input type="text" name="summary_date" value="{{ $summary_date_value ?? null }}" class="form-control form-control-sm border-primary bg-white d-inline-month">
                            @endif
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="row h-40">
             <!-- タブレット表示 -->
             <div class="col-12 px-0 pe-md-3 d-none d-sm-block d-xl-none mb-3">
                <div class="card shadow h-100">
                    <div class="fw-bold text-center card-body px-4 d-sm-flex justify-content-between overflow-y-auto">
                        <div class="flex-fill border-end">
                            <div class="fs-5 mb-2">合計勤務時間</div>
                            <div class="fs-4">{{ $total_working_time }}</div>                            
                        </div>
                        <div class="flex-fill">
                            <div class="mb-2 mb-2">コアタイム</div>
                            <div class="fs-4">{{ $total_core_time }}</div>
                        </div>
                        <div class="flex-fill">
                            <div class="mb-2 mb-2">フレキシブルタイム</div>
                            <div class="fs-4">{{ $total_flex_time }}</div>
                        </div>  
                    </div>
                </div>
            </div>
            <!-- スマホ・web表示 -->
            <div class="col-xl-3 h-100 px-0 pe-xl-2 d-sm-none d-xl-block">
                <div class="card shadow h-100">
                    <div class="card-body px-4 overflow-y-auto">
                        <div class="text-center fw-bold">
                            <div class="fs-5 mb-2">合計勤務時間</div>
                            <div class="fs-4 pb-3 border-bottom">{{ $total_working_time }}</div>                            
                        </div>
                        <div class="mt-4 fw-bold">
                            <span>コアタイム</span>
                            <div class="text-end fs-4">{{ $total_core_time }}</div>
                        </div>
                        <div class="mt-4 fw-bold">
                            <span>フレキシブルタイム</span>
                            <div class="text-end fs-4">{{ $total_flex_time }}</div>
                        </div>  
                    </div>
                </div>
            </div>
           
            <div class="col-12 col-md h-100 px-0 pe-md-2 ps-xl-2 mt-3 mt-sm-0">
                <div class="card shadow h-100">
                    <div class="card-header fw-bold">顧客業務詳細</div>
                    <div class="card-body overflow-y-auto">
                        <ul class="px-3">
                            @forelse($customer_work as $work)
                                <li @class(['p-3 border-bottom',
                                    'border-top' => $loop->first,
                                    ])>
                                    {{ $work['date'] }}<span class="ms-2">{{ $work['time'] }}</span>
                                    <div>{{ $work['customer'] }}<span class="ms-2">{{ $work['content'] }}</span></div>
                                    <div>{!! nl2br(e($work['detail'])) !!}</div>
                                </li>
                            @empty
                                <div>顧客業務はありません。</div>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md h-100 px-0 pe-md-2 ps-xl-2 my-3 my-md-0">
                <div class="card shadow h-100">
                    <div class="card-header fw-bold">社内業務詳細</div>
                    <div class="card-body overflow-y-auto">
                        <ul class="px-3">
                            @forelse($internal_work as $work)
                                <li @class(['p-3 border-bottom',
                                    'border-top' => $loop->first,
                                    ])>
                                    {{ $work['date'] }}<span class="ms-2">{{ $work['time'] }}</span><span class="ms-2">{{ $work['content'] }}</span>
                                    <div>{!! nl2br(e($work['detail'])) !!}</div>
                                </li>
                            @empty
                                <div>社内業務はありません。</div>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

<script>
// グラフ作成
var canvas = document.getElementById('summary_chart');
if(canvas) {
    ctx = canvas.getContext('2d');
    var chart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: @json($labels),
            datasets: [{
                label: '作業割合(%)',
                data: @json($data),
                backgroundColor: @json($colors),
            }]
        },
        options: {
            plugins:{
                legend: {
                    display: false,
                }
            }
            
        }
    });  
}


var canvasSm = document.getElementById('summary_chart_sm');
if(canvasSm) {
    var ctxSm = canvasSm.getContext('2d');
    var chart = new Chart(ctxSm, {
        type: 'doughnut',
        data: {
            labels: @json($labels),
            datasets: [{
                label: '作業割合',
                data: @json($data),
                backgroundColor: @json($colors),
            }]
        },
        options: {
            plugins:{
                legend: {
                    display: false,
                }
            }
            
        }
    });
}

</script>
@endsection
