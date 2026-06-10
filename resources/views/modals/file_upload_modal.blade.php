<div class="modal fade" id="upload" tabindex="-1" aria-labelledby="basicmodal">
    <div class="modal-dialog">
        <form id="uploadForm" action="" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-content bg-white">
                <div class="modal-header">
                    <h1 class="modal-title fw-bold fs-5">CSVアップロード</h1>
                    <a class="btn btn-close" data-bs-dismiss="modal" aria-label="Close"></a><!--×ボタン-->
                </div>
                <div class="modal-body">
                    <div class="mb-3">TKCから出力した「見積書の確認.csv」のうち​<br>更新したいデータをアップロードしてください。</div>
                    <div id="drop-zone" class="border border-secondary rounded p-4 text-center mb-3 bg-light" style="min-height: 120px;">
                        <p>ファイルドロップまたは選択してアップロードしてください。</p>
                        <input type="file" id="fileInput" name="file" accept=".csv, .xlsx" class="d-none">
                        <div id="upload-status" class="mt-3 text-center"></div>
                    </div>
                    <div class="d-flex justify-content-center">
                        <button type="button" class="btn btn-outline-primary mt-2 mb-2 w-50" aria-label="ファイルを選択" onclick="document.getElementById('fileInput').click()">ファイルを選択</button>
                    </div>
                </div>
                <div class="modal-footer d-flex justify-content-center gap-3">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">キャンセル</button>
                    <button type="button" class="btn btn-primary" id="uploadButton">アップロード</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        const dropzone = document.getElementById('drop-zone');
        const fileInput = document.getElementById('fileInput');
        const uploadButton = document.getElementById('uploadButton');
        const uploadStatus = document.getElementById('upload-status');

        dropzone.addEventListener('dragover', function (e) {
            e.preventDefault();
            dropzone.classList.add('border-primary');
        });

        dropzone.addEventListener('dragleave', function () {
            dropzone.classList.remove('border-primary');
        });

        dropzone.addEventListener('drop', function (e) {
            e.preventDefault();
            dropzone.classList.remove('border-primary');
            const file = e.dataTransfer.files[0];
            if(file) {
                fileInput.files = e.dataTransfer.files;
                uploadStatus.innerHTML = `選択されたファイル: <span class="fs-5 fw-bold">${file.name}</span><button id="uploadDelete" class="fs-5 ms-2 text-danger"><i class="bi bi-x-circle"></i></button>`;

                if (uploadDelete) {
                    uploadDelete.addEventListener('click', function () {
                        fileInput.value = '';
                        uploadStatus.innerHTML = '';
                        uploadDelete.remove();
                    })
                }
            }
        });

        fileInput.addEventListener('change', function () {
            const file = fileInput.files[0];
            if(file){
                uploadStatus.innerHTML = `選択されたファイル: <span class="fs-5 fw-bold">${file.name}</span><button id="uploadDelete" class="fs-5 ms-2 text-danger"><i class="bi bi-x-circle"></i></button>`;

                if (uploadDelete) {
                    uploadDelete.addEventListener('click', function () {
                        fileInput.value = '';
                        uploadStatus.innerHTML = '';
                        uploadDelete.remove();
                    })
                }
            }
        });

        // ファイル選択後、アップロードボタンがクリックされた場合の処理
        uploadButton.addEventListener('click', function () {
            if (fileInput.files.length === 0) {
                showToast('error', 'ファイルを選択してください');
            }
            else {
                uploadButton.disabled = true;
                document.getElementById('uploadForm').requestSubmit();
            }
        });

        // submit イベントでのアップロード処理
        document.getElementById('uploadForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(this);

            fetch('/order/upload-csv', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            })
            .then(response => {
                // console.log('Server response status:', response.status); // サーバーからのレスポンスをログに表示
                if (response.ok && response.headers.get('content-type')?.includes('application/json')) {
                    return response.json();
                } else if(response.headers.get('content-type')?.includes('application/json')){
                    return response.json().then(err => {
                        throw new Error(`[${response.status}] ${err.message || 'エラーが発生しました'}`);
                    });
                } else {
                    // レスポンス内容をテキストとして確認
                    return response.text().then(text => {
                        console.error('レスポンスの内容:', text);
                        throw new Error(`Server error: ${response.status} - ${text}`);
                    });
                }
            })

            .then(data => {
                if (data.status === 'success') {
                    // console.log('アップロード成功:', data.message);
                } else {
                    //TODO:エラーメッセージを修正
                    // console.error('アップロード失敗:', data.message);
                }
                // 成功メッセージを一時保存
                localStorage.setItem('toast_success', 'CSVファイルのアップロードに成功しました');
                location.reload();
            })
            .catch(error => {
                //TODO:エラーメッセージを修正
                showToast('error', 'CSVファイルのアップロードに失敗しました:\n' + error.message);
                console.error('アップロード中にエラーが発生:', error);
            })
            .finally(() => {
                uploadButton.disabled = false;
            });
            return false;
        });

    });
</script>
