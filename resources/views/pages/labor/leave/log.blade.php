        <!-- ログ -->
        @if($login_user->user_type == 2)<!--完成したら０に変更-->
            <div class="retention_pane tab-pane fade {{ $activeTab == 'leave-log' ? 'show active' : '' }} h-100 overflow-y-auto" id="leave-log" role="tabpanel" aria-labelledby="leave-log-tab">
                <div class="card-body">
                    <div class="d-md-flex mb-3">
                        <div class="dropdown">
                            <button class="btn btn-outline-primary btn-sm dropdown-toggle px-5" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                ログ番号
                            </button>
                            <ul class="dropdown-menu department_item">

                            </ul>
                            <button class="btn btn-outline-primary btn-sm dropdown-toggle px-5" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                操作
                            </button>
                            <ul class="dropdown-menu department_item">

                            </ul>
                            <button class="btn btn-outline-primary btn-sm dropdown-toggle px-5" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                期間
                            </button>
                            <ul class="dropdown-menu department_item">

                            </ul>
                            <button class="btn btn-outline-primary btn-sm dropdown-toggle px-5" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                期間
                            </button>
                        </div>
                        <div class="ms-4">
                            <button class="btn btn-primary btn-sm px-3"><i class="bi bi-search"></i></button>
                            <button class="btn btn-primary btn-sm">クリア</button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>ログ番号</th>
                                    <th>操作</th>
                                    <th>ユーザー</th>
                                    <th>残業日時</th>
                                    <th>操作したユーザー</th>
                                    <th>ログ内容</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>1</td>
                                    <td>2024/04/8</td>
                                    <td>宮嶋</td>
                                    <td>11-12</td>
                                    <td>管理者</td>
                                    <td></td>
                                </tr>
                                <!-- さらに行を追加 -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
