<div class="modal fade" id="sorting" tabindex="-1" aria-labelledby="basicmodal">
        <div class="modal-dialog">
            <div class="modal-content" style="background-color: white">
                <div class="modal-header">
                    <h1 class="modal-title fw-bold fs-5">並べ替え</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    <div class="d-grid gap-2 justify-content-center py-2">
                        <div class="d-flex mt-1">
                            <div class="d-flex mx-1">
                                <input type="radio" id="estimate_no" value="estimate_no" name="column" class="btn-check">
                                <label class="form-check-label btn btn-outline-primary" for="estimate_no">見積No.</label>
                            </div>
                            <div class="d-flex mx-1">
                                <input type="radio" id="customer_no" value="customer_no" name="column" class="btn-check">
                                <label class="form-check-label btn btn-outline-primary" for="customer_no">顧客名</label>
                            </div>
                            <div class="d-flex mx-1">
                                <input type="radio" id="estimate_money" value="estimate_money" name="column" class="btn-check">
                                <label class="form-check-label btn btn-outline-primary" for="estimate_money">受注金額</label>
                            </div>
                        </div>
                        <div class="d-flex my-3">
                            <div class="d-flex mx-1">
                                <input type="radio" id="scheduled_delivery" value="scheduled_delivery" name="column" class="btn-check">
                                <label class="form-check-label btn btn-outline-primary" for="scheduled_delivery">納期</label>
                            </div>
                            <div class="d-flex mx-1">
                                <input type="radio" id="created_at" value="created_at" name="column" class="btn-check">
                                <label class="form-check-label btn btn-outline-primary" for="created_at">登録日</label>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex pt-3 justify-content-center w-100 border-top">
                        <div class="d-flex mx-1 w-25">
                            <input type="radio" id="ascButton" value="asc" name="order" class="btn-check">
                            <label class="form-check-label btn btn-outline-primary w-100" for="ascButton">昇順</label>
                        </div>
                        <div class="d-flex mx-1 w-25">
                            <input type="radio" id="descButton" value="desc" name="order" class="btn-check">
                            <label class="form-check-label btn btn-outline-primary w-100" for="descButton">降順</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer d-flex justify-content-center">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">キャンセル</button>
                    <button type="button" class="btn btn-primary" id="decisionButton">決定</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function (){
            let sortColumn = 'id';
            let sortOrder = 'asc';

            document.querySelectorAll('.sortbutton').forEach(button => {
                button.addEventListener('click', function (){
                    sortColumn = this.id;
                    document.querySelectorAll('.sortbutton').forEach(btn => btn.classList.remove('active'));
                    this.classList.add('active');
                });
            });
            document.getElementById('ascButton').addEventListener('click', function (){
                sortOrder = 'asc';
                this.classList.add('active');
                document.getElementById('descButton').classList.remove('active');
            });
            document.getElementById('descButton').addEventListener('click', function (){
                sortOrder = 'desc';
                this.classList.add('active');
                document.getElementById('ascButton').classList.remove('active');
            });

            document.getElementById('decisionButton').addEventListener('click', function (){
                let columnelements = document.getElementsByName('column');
                let columnlen = columnelements.length;
                let columncheckValue = '';

                for(let i = 0; i< columnlen; i++){
                    if(columnelements.item(i).checked){
                        columncheckValue = columnelements.item(i).value;
                        break;
                    }
                }
                let orderelements = document.getElementsByName('order');
                let orderlen = orderelements.length;
                let ordercheckValue = '';

                for(let j = 0; j< orderlen; j++){
                    if(orderelements.item(j).checked){
                        ordercheckValue = orderelements.item(j).value;
                        break;
                    }
                }
                document.getElementById('sortColumn').value = columncheckValue;
                document.getElementById('sortOrder').value = ordercheckValue;

                document.getElementById('refinesearch').submit();
            });
        });
    </script>

<script>
document.addEventListener('DOMContentLoaded', function(){
    document.getElementById('decisionButton').addEventListener('click', function(){
        // 1) 選択中のソート条件を取得
        const col = document.querySelector('input[name="column"]:checked')?.value  || '';
        const ord = document.querySelector('input[name="order"]:checked')?.value   || '';

        // 2) 現在の URL クエリを読み込み
        const params = new URLSearchParams(window.location.search);

        // 3) sortColumn / sortOrder をセット（既存の値があれば上書き）
        params.set('sortColumn', col);
        params.set('sortOrder',  ord);

        // 4) パス＋クエリで再遷移
        window.location.href = window.location.pathname + '?' + params.toString();
    });
});
</script>