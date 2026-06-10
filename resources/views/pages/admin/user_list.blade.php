@extends('layouts.base')

@section('title', 'ユーザー管理')

@section('content')

<!-- DB登録結果 -->
<div class="toast-container position-fixed top-0 end-0">
    @if (session('success'))
        <div id="liveToast" class="toast text-bg-success show">
            <div class="toast-body d-flex justify-content-between align-items-center">
                <span>{!! session('success') !!}</span>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    @endif
</div>

<div class="card shadow my-3">
    <div class="card-body">
        <div class="mb-2 d-flex justify-content-between align-items-end">
            @include('components.user_search_dropdown', ['users' => $users])
        </div>
        <div class="table-responsive">
            <table class="table text-center table-sm table-bordered text-nowrap">
                <thead class="table-light">
                    <tr>
                        <th style="width: 5%;">No.</th>
                        <th style="width: 10%;">名前</th>
                        <th style="width: 10%;">勤務先</th>
                        <th style="width: 10%;">所属部署</th>
                        <th style="width: 5%;">ユーザー<br>タイプ</th>
                        <th style="width: 5%;">管理権限</th>
                        <th style="width: 10%;">登録日</th>
                        <th style="width: 10%;">更新日</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $index => $val)
                        <tr class="align-middle">
                            <td>{{ ($users->currentPage() - 1) * $users->perPage() + $index + 1 }}</td>
                            <td>{{ $val->last_name }} {{ $val->first_name }}</td>
                            <td>{{ $val->workplace }}</td>
                            <td>{{ $val->alias }}</td>
                            <td>
                                @if ($val->user_type == 0)
                                    管理者
                                @elseif ($val->user_type == 1)
                                    一般
                                @endif
                            </td>
                            <td>
                                @if ($val->auth_labor == 1 && $val->auth_project == 1)
                                    労務管理者<br>受注管理者
                                @else
                                    @if ($val->auth_labor == 1)
                                        労務管理者
                                    @endif
                                    @if ($val->auth_project == 1)
                                        受注管理者
                                    @endif
                                @endif
                            </td>
                            <td>{{ \Carbon\Carbon::parse($val->created_at)->format('Y/m/d') }}<br>{{ \Carbon\Carbon::parse($val->created_at)->format('H:i') }}</td>
                            <td>{{ \Carbon\Carbon::parse($val->updated_at)->format('Y/m/d') }}<br>{{ \Carbon\Carbon::parse($val->updated_at)->format('H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-center">
            <nav aria-label="Page navigation example">
                <ul class="pagination">
                    <li class="page-item {{ $users->onFirstPage() ? 'disabled' : '' }}">
                        <a class="page-link" href="{{ $users->previousPageUrl() }}" aria-label="Previous">
                            <span aria-hidden="true">&laquo;</span>
                        </a>
                    </li>
                    @for ($i = 1; $i <= $users->lastPage(); $i++)
                        <li class="page-item {{ $users->currentPage() == $i ? 'active' : '' }}">
                            <a class="page-link" href="{{ $users->url($i) }}">{{ $i }}</a>
                        </li>
                    @endfor
                    <li class="page-item {{ !$users->hasMorePages() ? 'disabled' : '' }}">
                        <a class="page-link" href="{{ $users->nextPageUrl() }}" aria-label="Next">
                            <span aria-hidden="true">&raquo;</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </div>
</div>
@endsection
