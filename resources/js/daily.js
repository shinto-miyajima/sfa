import './bootstrap';
import { isHoliday } from '@holiday-jp/holiday_jp';

// 要素の高さを画面に合わせる
window.addEventListener('DOMContentLoaded', () => {
    const innerH = window.innerHeight;
    const activeTab = document.querySelector('.tab-pane.active');
    if(activeTab && location.pathname.includes('/daily')) {
        const elem = activeTab.querySelector('.card_height').getBoundingClientRect();
        const elemHiehgt = innerH - elem.top - 40;
    
        const cardHeight = document.querySelectorAll('.card_height');
        cardHeight.forEach((card) => {
            card.style.height = elemHiehgt + 'px';
        })
    }
});

// 日報一覧へブラウザバックしたときに、検索条件を保持したままリロード
window.addEventListener("pageshow", function(event) {
    const navType = performance.getEntriesByType("navigation")[0]?.type;
    const isHistoryNavigation = event.persisted || navType === "back_forward";
  
    if (isHistoryNavigation) {
      const path = location.pathname;
      if (path.includes('/daily/list/whole') || location.search.includes('whole') || path.includes('/daily/list/submit') || location.search.includes('submit')) {
        window.location.reload();
      }
    }
});

// タブ切替時にURLも変更する
const tabOwn = document.querySelector('#tab_own');
const tabWhole = document.querySelector('#tab_whole');
const tabSubmit = document.querySelector('#tab_submit');
if(tabOwn || tabWhole || tabSubmit) {
    const params = new URLSearchParams(location.search);
    
    tabOwn.addEventListener('click', function() {
        if(params.toString().includes('type=own')) {
            history.pushState('', '', '/daily/list?' + params);
        } else {
            history.pushState('', '', '/daily/list/own');
        }
    });

    tabWhole.addEventListener('click', function() {
        if(params.toString().includes('type=whole')) {
            history.pushState('', '', '/daily/list?' + params);
        } else {
            history.pushState('', '', '/daily/list/whole');
        }
    });

    tabSubmit.addEventListener('click', function() {
        if(params.toString().includes('type=submit')) {
            history.pushState('', '', '/daily/list?' + params);
        } else {
            history.pushState('', '', '/daily/list/submit');
        }
    })
}


// 部署を選択したら、該当ユーザーのみ表示される
function userNarrowDown(value) {
    const dSelectUser = document.querySelectorAll('.d_select_user');
    let appendClass = 'dept' + value;

    if(appendClass == 'dept'){
        dSelectUser.forEach(e => {
            e.classList.remove('d-none');
        });
    } else {
        dSelectUser.forEach(e => {
            if(!e.classList.contains(appendClass)){
                e.classList.add('d-none');
            } else {
                e.classList.remove('d-none');
            }
        });
    }
}

const dSelectDept = document.querySelector('#d_select_dept');
if(dSelectDept) {
    let deptVal = dSelectDept.value;
    userNarrowDown(deptVal);

    dSelectDept.addEventListener('change', function() {
        let deptVal = dSelectDept.value;
        userNarrowDown(deptVal);
    });
}

const dSelectDeptSm = document.querySelector('#d_select_dept_sm');
if(dSelectDeptSm) {
    let deptVal = dSelectDeptSm.value;
    userNarrowDown(deptVal);

    dSelectDeptSm.addEventListener('change', function() {
        let deptVal = dSelectDeptSm.value;
        userNarrowDown(deptVal);
    });
}

// 日報作成 /////////////////////////////
function timeAdjust(inputTime) { // 入力された時刻を日時データに変換
    let inputTimeStr = inputTime.value.split(':'); 
    let inputHour = inputTimeStr[0];
    let inputMin = inputTimeStr[1];

    let calcDatetime = new Date(dWorkDate.value);
    calcDatetime.setHours(inputHour);
    calcDatetime.setMinutes(inputMin);

    return calcDatetime;
}

function totalTimeCalc(start, end) { // 開始と終了時間から合計時間(分)を算出
    let dStartTime = timeAdjust(start);
    let dEndTime = timeAdjust(end);

    // 開始時刻 > 終了時刻の場合、終了日時に１日加算
    if(dStartTime > dEndTime){
        dEndTime.setDate(dEndTime.getDate() + 1);
    }
    let dailyTotalTime = dEndTime.getTime() - dStartTime.getTime();
    dailyTotalTime = dailyTotalTime > 0 ? dailyTotalTime / (60*1000) : 0;

    return dailyTotalTime;
}

function showTotalTime(total, span = null, input = null) { // 計算結果を表示とvalueの設定
    if(!Number.isNaN(total) && total > 0) {
        let hours = Math.floor(total / 60);
        let minutes = total % 60;
        let TimeFormat = hours + '時間' + minutes + '分';

        if(span) {
            span.innerHTML = TimeFormat;
        }

        if(input){
            input.value = total;
        }
    } else {
        if(span) {
            span.innerHTML = '0時間0分';
        }
        if(input) {
            input.value = '';
        }
    }
}

function inOutsideTimeCalc() { // 外勤と内勤業務の時間計算、表示
    const workCard = document.querySelectorAll('.work_card');
    const outsideWorkSpan = document.querySelector('#d_outside_time');
    const outsideWorkInput = document.querySelector('input[name="d_outside_time"]');
    const insideWorkSpan = document.querySelector('#d_inside_time');
    const insideWorkInput = document.querySelector('input[name="d_inside_time"]');

    let workTimeArr = [];
    workCard.forEach((card, index) => {
        const contentSelect = card.querySelector('.work_card_content');
        const selectOption = contentSelect.options[contentSelect.selectedIndex];
        const selectType = selectOption.className;

        let workTimeVal = card.querySelector('input.work_card_time').value;
        workTimeVal = workTimeVal == '' ? 0 : workTimeVal;

        workTimeArr[index] = [selectType, workTimeVal];
    });

    let outsideWorkTime = 0;
    let insideWorkTime = 0;

    workTimeArr.forEach((array) => {
        if(array[0] == 'outside') {
            outsideWorkTime += parseInt(array[1]);
        } else if(array[0] == 'inside') {
            insideWorkTime += parseInt(array[1]);
        }
    });

    showTotalTime(outsideWorkTime, outsideWorkSpan, outsideWorkInput);
    showTotalTime(insideWorkTime, insideWorkSpan, insideWorkInput);
}

function workTypeTimeCalc() { // 業務種類別の時間計算、表示
    const workCard = document.querySelectorAll('.work_card');
    const projectWorkSpan = document.querySelector('#d_project_time');
    const projectWorkInput = document.querySelector('input[name="d_project_time"]');
    const internalWorkSpan = document.querySelector('#d_internal_time');
    const internalWorkInput = document.querySelector('input[name="d_internal_time"]');
    const customerWorkSpan = document.querySelector('#d_customer_time');
    const customerWorkInput = document.querySelector('input[name="d_customer_time"]');

    let workTimeArr = [];
    workCard.forEach((card, index) => {
        let workCardType = card.querySelector('.work_card_type').value;
        let workTimeVal = card.querySelector('input.work_card_time').value;
        workTimeVal = workTimeVal == '' ? 0 : workTimeVal;

        workTimeArr[index] = [workCardType, workTimeVal];
    });

    let projectWorkTime = 0;
    let internalWorkTime = 0;
    let customerWorkTime = 0;

    workTimeArr.forEach((array) => {
        if(array[0] == 0) {
            projectWorkTime += parseInt(array[1]);
        } else if(array[0] == 1) {
            internalWorkTime += parseInt(array[1]);
        } else if(array[0] == 2) {
            customerWorkTime += parseInt(array[1]);
        }
    });

    showTotalTime(projectWorkTime, projectWorkSpan, projectWorkInput);
    showTotalTime(internalWorkTime, internalWorkSpan, internalWorkInput);
    showTotalTime(customerWorkTime, customerWorkSpan, customerWorkInput);
}

const parentDailyWork = document.getElementById('daily-work'); // 業務報告カードを表示する親要素
const dailyWrokCardNum = document.querySelector('input[name="work_card_num"]'); // 業務報告カードの数

if(parentDailyWork) { // 業務報告の個々の作業時間計算
    const dailyWorkChildNum = parentDailyWork.childElementCount;
    dailyWrokCardNum.value = dailyWorkChildNum;

    const firstRegularWork = parentDailyWork.querySelectorAll('.regular_work');
    if(firstRegularWork){
        inOutsideTimeCalc();
        workTypeTimeCalc();
    }

    parentDailyWork.addEventListener('click', function(e) {
        if(e.target.nodeName == 'INPUT') {
            const targetCard = e.target.closest('div.work_card');

            e.target.addEventListener('change', function() {
                workCardTimeCalc(targetCard);
            })
        }

        if(e.target.nodeName == 'SELECT') {
            inOutsideTimeCalc();
        }

        const cardCloseBtn = e.target.closest('button');
        if(cardCloseBtn && cardCloseBtn.classList.contains('d_close_btn')) { // 業務の削除
            cardCloseBtn.closest('div.work_card').remove();
            workTypeTimeCalc();
            inOutsideTimeCalc();

            const workCard = document.querySelectorAll('.work_card');
            const dailyMessageTemplate = document.getElementById('daily-message-template'); // カードがないときの初期メッセージ
            if(workCard.length < 1) {
                const messageClone = dailyMessageTemplate.content.cloneNode(true);
                parentDailyWork.appendChild(messageClone);
            }
        }
    });

    parentDailyWork.addEventListener('keyup', function(e) {
        if (e.key == "Tab") {
            if(e.target.nodeName == 'INPUT') {
                const targetCard = e.target.closest('div.work_card');
    
                e.target.addEventListener('focusout', function() {
                    workCardTimeCalc(targetCard);
                })
            }
        }
    });

    function workCardTimeCalc(target) {
        const targetStart = target.querySelector('.work_card_start');
        const targetEnd = target.querySelector('.work_card_end');
        let dStartTime = timeAdjust(targetStart);
        let dEndTime = timeAdjust(targetEnd);

        const dRestStart = document.querySelector('.d_rest_start');
        const dRestEnd = document.querySelector('.d_rest_end');
        let dRestStartTime = timeAdjust(dRestStart);
        let dRestEndTime = timeAdjust(dRestEnd);

        let workCardTotalTime = workTimeSubtract(dStartTime.getTime(), dEndTime.getTime(), dRestStartTime.getTime(), dRestEndTime.getTime());

        const workCardTime = target.querySelector('span.work_card_time');
        const workCardTimeInput = target.querySelector('input.work_card_time');

        showTotalTime(workCardTotalTime, workCardTime, workCardTimeInput);
        workTypeTimeCalc();
        inOutsideTimeCalc();
    }
}

function workTimeSubtract(workStart, workEnd, subStart, subEnd) {
    // 勤務時間の基本差分（ミリ秒）
    let totalWorkTime = workEnd - workStart;

    // 休憩時間が適切に入力されている場合のみ引く
    if (isValidTime(subStart) && isValidTime(subEnd)) {
        // 休憩時間が勤務時間内にある場合のみ差し引き
        if (!(subEnd <= workStart || workEnd <= subStart)) {
            const subTotalTime = subEnd - subStart;

            if(workStart < subStart && subStart < workEnd) {
                if(workEnd < subEnd) {
                    totalWorkTime = subStart - workStart;
                } else {
                    totalWorkTime -= subTotalTime;
                }
            } else if(subStart <= workStart) {
                if(workEnd < subEnd) {
                    totalWorkTime = 0;
                } else {
                    totalWorkTime = workEnd - subEnd;
                }
            }
        }
    }

    return totalWorkTime > 0 ? totalWorkTime / (60 * 1000) : 0;
}
function isValidTime(time) {
    return typeof time === 'number' && !isNaN(time);
}

// ボタンの取得
const addOrderCardBtn = document.getElementById('d-order-card');
const addInternalCardBtn = document.getElementById('d-internal-card');
const addCustomerCardBtn = document.getElementById('d-customer-card');
// 業務のテンプレートを取得
const dOrderCardTemplate = document.getElementById('d-order-card-template');
const dInternalCardTemplate = document.getElementById('d-internal-card-template');
const dCustomerCardTemplate = document.getElementById('d-customer-card-template');

// ページを開いた時点の業務カード数
let childElemNum = 0;
if(dailyWrokCardNum && dailyWrokCardNum.value > 0) {
    childElemNum = dailyWrokCardNum.value;
}

function countWorkCard() { // カードを追加した回数を加算＆クラス名作成
    childElemNum++;
    let cardNameNum = 'work_card' + childElemNum;
    return cardNameNum;
}

if(addOrderCardBtn) { // 受注案件の追加
    addOrderCardBtn.addEventListener('click', function() {
        const dailyCardClone = dOrderCardTemplate.content.cloneNode(true);
        const dailyWorkCardName = countWorkCard();

        cardNameAssign(dailyCardClone, dailyWorkCardName);
    });    
}

if(addCustomerCardBtn) { // 顧客業務の追加
    addCustomerCardBtn.addEventListener('click', function() {
        const dailyCardClone = dCustomerCardTemplate.content.cloneNode(true);
        const dailyWorkCardName = countWorkCard();

        cardNameAssign(dailyCardClone, dailyWorkCardName);
    });    
}

if(addInternalCardBtn) { // 社内業務の追加
    addInternalCardBtn.addEventListener('click', function() {
        const dailyCardClone = dInternalCardTemplate.content.cloneNode(true);
        const dailyWorkCardName = countWorkCard();

        cardNameAssign(dailyCardClone, dailyWorkCardName);
    });    
}

function cardNameAssign(clone, cardNum, work = null) { // 各業務報告カードの要素に名前を割り当てる
    const dailyworkCardStart = clone.querySelector('.work_card_start');
    dailyworkCardStart.setAttribute('name', cardNum + '[start]');

    const dailyworkCardEnd = clone.querySelector('.work_card_end');
    dailyworkCardEnd.setAttribute('name', cardNum + '[end]');

    const dailyworkCardTime = clone.querySelector('input.work_card_time');
    dailyworkCardTime.setAttribute('name', cardNum + '[time]');

    const dailyworkCardContent = clone.querySelector('.work_card_content');
    dailyworkCardContent.setAttribute('name', cardNum + '[content]');

    const dailyworkCardDetail = clone.querySelector('.work_card_detail');
    dailyworkCardDetail.setAttribute('name', cardNum + '[detail]');

    const dailyworkCardType = clone.querySelector('.work_card_type');
    dailyworkCardType.setAttribute('name', cardNum + '[type]');
    
    const dailyworkCardProject = clone.querySelector('.work_card_project');
    if(dailyworkCardProject){
        dailyworkCardProject.setAttribute('name', cardNum + '[project]');
    }
    
    const dailyworkCardCustomer = clone.querySelector('.work_card_customer');
    if(dailyworkCardCustomer) {
        dailyworkCardCustomer.setAttribute('name', cardNum + '[customer]');
    }

    if(work != null) { // 定期業務の追加ではvalueも設定
        dailyworkCardStart.value = work['start_at'];
        dailyworkCardEnd.value = work['end_at'];

        const workCardTime = clone.querySelector('span.work_card_time');
        showTotalTime(work['work_total'], workCardTime, dailyworkCardTime);

        dailyworkCardContent.querySelector("option[value='" + work['daily_work_content_id'] + "']").setAttribute("selected", "selected");
        dailyworkCardDetail.value = work['work_detail'];

        const workCardDiv = clone.querySelector('.work_card');
        workCardDiv.classList.add('regular_work');
    }
    
    parentDailyWork.appendChild(clone);
    dailyWorkContent();
}

function dailyWorkContent() { // 業務報告の追加したカードにイベントを適用
    const timeOption = {
        dateFormat: "H:i",
        locale: "ja",
        enableTime: true,
        noCalendar: true,
        time_24hr: true,
        minuteIncrement: 15,
    };
    flatpickr('.f-time', timeOption);

    // 初期メッセージがあれば消す
    const dailyMessage = document.getElementById('daily-work-message');
    if(dailyMessage) { 
        parentDailyWork.removeChild(dailyMessage);
    }

    dailyWrokCardNum.value = childElemNum;
}

// 勤務日
const dWorkDate = document.querySelector('.d_work_date');
// 勤務時間
const dWorkStart = document.querySelector('.d_work_start');
const dWorkEnd = document.querySelector('.d_work_end');
const dWorkingTimeSpan = document.querySelector('#d_working_time');
const dCoreTimeSpan = document.querySelector('#d_core_time');
const dFlexTimeSpan = document.querySelector('#d_flex_time');
const dWrokingTimeInput = document.querySelector('input[name="d_working_time"]');
const dRestTimeInput = document.querySelector('input[name="d_rest_time"]');
const dCoreTimeInput = document.querySelector('input[name="d_core_time"]');
const dFlexTimeInput = document.querySelector('input[name="d_flex_time"]');

// 休憩時間
const dRestStart = document.querySelector('.d_rest_start');
const dRestEnd = document.querySelector('.d_rest_end');
const dRestCheck = document.querySelector('#d_rest_check');

// 時間有休・中抜け
const dLeave1Start = document.querySelector('.d_leave1_start');
const dLeave1End = document.querySelector('.d_leave1_end');
const dLeave1Time = document.querySelector('.d_leave1_time');
const dLeave2Start = document.querySelector('.d_leave2_start');
const dLeave2End = document.querySelector('.d_leave2_end');
const dLeave2Time = document.querySelector('.d_leave2_time');

if(dLeave1Start || dLeave1End) {
    if(dLeave1Start.value != '' && dLeave1End.value != ''){
        dailyWorkingTimeCal();
    }
}
if(dLeave2Start || dLeave2End) {
    if(dLeave2Start.value != '' && dLeave2End.value != ''){
        dailyWorkingTimeCal();
    }
}

// 勤務時間の計算
function dailyWorkingTimeCal() {
    let dStartTime = timeAdjust(dWorkStart);
    let dEndTime = timeAdjust(dWorkEnd);

    // 開始時刻 > 終了時刻の場合、終了日時に１日加算
    if(dStartTime > dEndTime){
        dEndTime.setDate(dEndTime.getDate() + 1);
    }
    let dWorkingTime = dEndTime.getTime() - dStartTime.getTime();
    dWorkingTime = dWorkingTime > 0 ? dWorkingTime / (60 * 1000) : 0;

    // 時間休暇の調整
    let dLeave1StartTime = timeAdjust(dLeave1Start);
    let dLeave1EndTime = timeAdjust(dLeave1End);
    let dLeave2StartTime = timeAdjust(dLeave2Start);
    let dLeave2EndTime = timeAdjust(dLeave2End);

    if(dLeave1Start && dLeave1End){
        if(dLeave1StartTime >= dStartTime && dLeave1EndTime <= dEndTime) {
            dWorkingTime = dWorkingTime - dLeave1Time.value;
        }
    }
    if(dLeave2Start && dLeave2End){
        if(dLeave2StartTime >= dStartTime && dLeave2EndTime <= dEndTime) {
            dWorkingTime = dWorkingTime - dLeave2Time.value;
        }
    }

    // 休憩時間
    let dRestStartTime = timeAdjust(dRestStart);
    let dRestEndTime = timeAdjust(dRestEnd);
    let dRestTime = dRestEndTime.getTime() - dRestStartTime.getTime();
    dRestTime = dRestTime > 0 ? dRestTime / (60 * 1000) : 0;
    dRestTimeInput.value = dRestTime;

    const totalWorkingTime = dWorkingTime - dRestTime;
    showTotalTime(totalWorkingTime, dWorkingTimeSpan, dWrokingTimeInput);

    const coreTime = coreTimeCalc(dStartTime, dEndTime, dLeave1StartTime, dLeave1EndTime, dLeave2StartTime, dLeave2EndTime);
    showTotalTime(coreTime, dCoreTimeSpan, dCoreTimeInput);

    const totalFlexTime = totalWorkingTime - coreTime;
    showTotalTime(totalFlexTime, dFlexTimeSpan, dFlexTimeInput);
}

function coreTimeCalc(workStart, workEnd, leave1Start, leave1End, leave2Start, leave2End) {
    let coreStart = new Date(dWorkDate.value);
    coreStart.setHours(10);
    let coreAmEnd = new Date(dWorkDate.value);
    coreAmEnd.setHours(12);
    let corePmStart = new Date(dWorkDate.value);
    corePmStart.setHours(13);
    let coreEnd = new Date(dWorkDate.value);
    coreEnd.setHours(16);
    let totalCoreTime = 0;

    if(coreStart.getDay() != 0 && coreStart.getDay() != 6 && !isHoliday(coreStart)) {
         // 10:00～16:00 のコアタイムのうち、勤務時間と重なる部分を抽出
            const overlapAmStart = new Date(Math.max(workStart, coreStart));
            const overlapAmEnd = new Date(Math.min(workEnd, coreAmEnd));
            let dCoreTime1 = (overlapAmEnd - overlapAmStart) / (60 * 1000);
            dCoreTime1 = dCoreTime1 > 0 ? dCoreTime1 : 0;
    
            const overlapPmStart = new Date(Math.max(workStart, corePmStart));
            const overlapPmEnd = new Date(Math.min(workEnd, coreEnd));
            let dCoreTime2 = (overlapPmEnd - overlapPmStart) / (60 * 1000);
            dCoreTime2 = dCoreTime2 > 0 ? dCoreTime2 : 0;
    
            totalCoreTime = dCoreTime1 + dCoreTime2;
            // 時間休暇の調整
            if(totalCoreTime > 0){// ※ setHours() を使うと分が落ちるため Date を丸ごと合わせる
                if (workStart > coreStart) {
                    coreStart.setHours(workStart.getHours(), workStart.getMinutes(), 0, 0);
                }
                if (workEnd < coreEnd) {
                    coreEnd.setHours(workEnd.getHours(), workEnd.getMinutes(), 0, 0);
                }


                if(dLeave1Time.value > 0){
                    totalCoreTime = coreTimeAndLeaveAdjust(
                        coreStart, coreEnd,
                        totalCoreTime,
                        leave1Start, leave1End,
                        dLeave1Time.value
                    );
                }
                if(dLeave2Time.value > 0){
                    totalCoreTime = coreTimeAndLeaveAdjust(
                        coreStart, coreEnd,
                        totalCoreTime,
                        leave2Start, leave2End,
                        dLeave2Time.value
                    );
                }
            }
            totalCoreTime = totalCoreTime > 300 ? 300 : totalCoreTime;
        }
    
    return totalCoreTime;
}

// （既存の定数定義部はそのまま…）
const inputsToWatch = [
    dWorkStart, dWorkEnd,
    dRestStart, dRestEnd,
    dLeave1Start, dLeave1End,
    dLeave2Start, dLeave2End
];

// ページ読み込み時
window.addEventListener('DOMContentLoaded', () => {
  // ①開始・終了時刻が入っていれば一度計算
    if (dWorkStart && dWorkEnd && dWorkStart.value !== '' && dWorkEnd.value !== '')  {
        dailyWorkingTimeCal();
    }
    // ②入力欄の変更に応じて再計算
    inputsToWatch.forEach(el => {
        if (el) {
        el.addEventListener('change', dailyWorkingTimeCal);
        // もしテキスト入力なら blur 時にも
        el.addEventListener('blur', dailyWorkingTimeCal);
        }
    });
});

function coreTimeAndLeaveAdjust(cStart, cEnd, ctime, lStart, lEnd, lTime) {
    let flexLeaveTime = 0;
    let result = ctime;
    if(lStart >= cStart && lEnd <= cEnd) {
        result = ctime - lTime;

    } else if(lStart < cStart && lEnd <= cEnd && lEnd > cStart) {
        flexLeaveTime = cStart.getTime() - lStart.getTime();
        flexLeaveTime = flexLeaveTime > 0 ? flexLeaveTime / (60 * 1000) : 0;
        result = ctime - (lTime - flexLeaveTime);

    } else if(lStart >= cStart && lEnd > cEnd && lStart < cEnd) {
        flexLeaveTime = lEnd.getTime() - cEnd.getTime();
        flexLeaveTime = flexLeaveTime > 0 ? flexLeaveTime / (60 * 1000) : 0;
        result = ctime - (lTime - flexLeaveTime);
    }
    
    return result;
}

if(dWorkStart) {
    dWorkStart.addEventListener('change', function () {
        dailyWorkingTimeCal();
    });
}
if(dWorkEnd) {
    dWorkEnd.addEventListener('change', function () {
        dailyWorkingTimeCal();
    });
}

if(dRestCheck) {
    dRestCheck.addEventListener('click', function () {
        if(dRestCheck.checked){ // 休憩なしにチェックを入れたら
            dRestStart.value = '';
            dRestEnd.value = '';
            dailyWorkingTimeCal();
        }
    });
}

if(dRestStart) {
    dRestStart.addEventListener('change', function () {
        if(dRestStart.value != null){
            dRestCheck.checked = false;
        }
        dailyWorkingTimeCal();
    });
}
if(dRestEnd) {
    dRestEnd.addEventListener('change', function () {
        if(dRestEnd.value != null){
            dRestCheck.checked = false;
        }
        dailyWorkingTimeCal();
    });
}

// 残業時間
const dOvertime1Start = document.querySelector('.d_overtime1_start');
const dOvertime1End = document.querySelector('.d_overtime1_end');
const dOvertime1Time = document.querySelector('.d_overtime1_time');
const dOvertime2Start = document.querySelector('.d_overtime2_start');
const dOvertime2End = document.querySelector('.d_overtime2_end');
const dOvertime2Time = document.querySelector('.d_overtime2_time');

// let dailyOvertime1;
// let dailyOvertime2;

if(dOvertime1Start || dOvertime1End) {
    if(dOvertime1Start.value != null && dOvertime1End.value != null){
        // dailyOvertime1 = totalTimeCalc(dOvertime1Start, dOvertime1End);
        totalOverTime(dOvertime1Time.value, dOvertime2Time.value);
    }
}
if(dOvertime2Start || dOvertime2End) {
    if(dOvertime2Start.value != null && dOvertime2End.value != null){
        // dailyOvertime2 = totalTimeCalc(dOvertime2Start, dOvertime2End);
        totalOverTime(dOvertime1Time.value, dOvertime2Time.value);
    }
}

function totalOverTime(first = null, second = null) {
    const dOvertimeSpan = document.querySelector('#d_overtime_time');
    const dOverTimeInput = document.querySelector('input[name="d_overtime_time"]');

    console.log('--- totalOverTime called ---');
    console.log('Raw arguments:', first, second);

    // "4時間00分" → 分数に変換
    const minutes1 = parseTimeToMinutes(first);
    const minutes2 = parseTimeToMinutes(second);
    const totalOvertime = minutes1 + minutes2;

    console.log('Parsed minutes:', minutes1, minutes2, '=> totalOvertime:', totalOvertime);

    // 表示更新
    showTotalTime(totalOvertime, dOvertimeSpan, dOverTimeInput);

    console.log('After showTotalTime:');
    console.log('dOvertimeSpan.textContent:', dOvertimeSpan.textContent);
    console.log('dOverTimeInput.value:', dOverTimeInput.value);
}

// "4時間00分" を分に変換する関数
function parseTimeToMinutes(text) {
    if (!text) return 0;
    if (typeof text !== 'string') return 0;

    const match = text.match(/(\d+)時間(\d+)分/);
    if (match) {
        return parseInt(match[1], 10) * 60 + parseInt(match[2], 10);
    }
    return 0;
}
// 懸念案件
let worryProjectNum = document.querySelector('input[name="worry_project_num"]');
let worryProjectNumVal = 0;
if(worryProjectNum && worryProjectNum.value > 0) {
    worryProjectNumVal = worryProjectNum.value - 1;
}

function countWorryProject() { // カードを追加した回数を記録
    worryProjectNumVal++;
    let cardNameNum = 'worry_project' + worryProjectNumVal;
    return cardNameNum;
}

const parentDailyWorry =  document.getElementById('daily-worry'); // 懸念案件を表示する親要素
const addWorryCardBtn = document.getElementById('d-worry-card');

if(addWorryCardBtn) {
    addWorryCardBtn.addEventListener('click', function() {
        const dWorryCardTemplate = document.getElementById('d-worry-card-template'); // カードのテンプレート
        const dailyCardClone = dWorryCardTemplate.content.cloneNode(true);
        let dailyWorryProjectNum = countWorryProject();

        const dailyWorryProjectId = dailyCardClone.querySelector('.worry_project_id');
        dailyWorryProjectId.setAttribute('name', dailyWorryProjectNum + '[id]');
        const dailyWorryProjectCustomer = dailyCardClone.querySelector('.worry_project_customer');
        dailyWorryProjectCustomer.setAttribute('name', dailyWorryProjectNum + '[customer]');
        const dailyWorryProjectProject = dailyCardClone.querySelector('.worry_project_name');
        dailyWorryProjectProject.setAttribute('name', dailyWorryProjectNum + '[project]');
        const dailyWorryProjectNote = dailyCardClone.querySelector('.worry_project_note');
        dailyWorryProjectNote.setAttribute('name', dailyWorryProjectNum + '[note]');

        parentDailyWorry.appendChild(dailyCardClone);
        worryProjectNum.value = worryProjectNumVal + 1;

        var dailyWorryMessage = document.getElementById('daily-worry-message');
        if(dailyWorryMessage) {
            parentDailyWorry.removeChild(dailyWorryMessage);
        }
    });   
}

// 懸念案件の削除
if(parentDailyWorry) {
    parentDailyWorry.addEventListener('click', function(e) {
        const dailyWorryMessageTemplate = document.getElementById('daily-worry-message-template'); // カードがないときのメッセージ
        const cardCloseBtn = e.target.closest('button');

        if(cardCloseBtn.classList.contains('d_close_btn')) {
            cardCloseBtn.closest('div.worry_project_card').remove();

            const worryProjectCard = document.querySelectorAll('.worry_project_card');
            if(worryProjectCard.length < 1) {
                const messageClone = dailyWorryMessageTemplate.content.cloneNode(true);
                parentDailyWorry.appendChild(messageClone);
            }
        }
    });
}

// 日報提出
const dailySubmitBtn = document.querySelector('#d_submit');
const dailyForm = document.querySelector('#d_form');

let isDailySubmitting = false;

if(dailySubmitBtn) {
    dailySubmitBtn.addEventListener('click', function() {

        // ★ 二重送信防止
        if (isDailySubmitting) return;
        isDailySubmitting = true;

        // ★ ボタン無効化
        dailySubmitBtn.disabled = true;
        dailySubmitBtn.classList.add('disabled');

        document.querySelector('.cancel_btn').classList.add('d-none');
        dailySubmitBtn.querySelector('.d_submit_text').classList.add('d-none');
        dailySubmitBtn.querySelector('.d_submit_spinner').classList.remove('d-none');

        const submitType = document.createElement('input');
        submitType.type = 'hidden';
        submitType.name = 'daily_btn';
        submitType.value = 1;
        dailyForm.appendChild(submitType);

        dailyForm.submit();
    })
}

if (dailyForm) {
    dailyForm.addEventListener('submit', function (e) {

        if (isDailySubmitting) {
            e.preventDefault();
            return;
        }

        isDailySubmitting = true;

        // すべてのボタンを無効化
        document.querySelectorAll('#d_form button').forEach(btn => {
            btn.disabled = true;
        });

        // 送信ボタンだけ表示切替
        if (dailySubmitBtn) {
            document.querySelector('.cancel_btn')?.classList.add('d-none');
            dailySubmitBtn.querySelector('.d_submit_text')?.classList.add('d-none');
            dailySubmitBtn.querySelector('.d_submit_spinner')?.classList.remove('d-none');
        }
    });
}

// 下書き保存
const draftBtn = document.querySelector('.draft_button');

// 下書き保存
if (draftBtn) {
    draftBtn.addEventListener('click', function () {

        // hidden追加
        const submitType = document.createElement('input');
        submitType.type = 'hidden';
        submitType.name = 'daily_btn';
        submitType.value = 0;
        dailyForm.appendChild(submitType);

        dailyForm.requestSubmit(); // submitより安全
    });
}

// 日報削除
const dailyDeleteExe = document.querySelector('#daily_delete_exe');
if(dailyDeleteExe) {
    dailyDeleteExe.addEventListener('click', function() {
        document.querySelector('#daily_del').submit();
    });
}

// コメント機能
const commentCard = document.querySelector('.comment_card');
if(commentCard) {
    commentCard.addEventListener('click', function(e) {
        if(e.target.classList.contains('reply_btn')) {
            const replyBtn = e.target.closest('button');
            const commentId = replyBtn.dataset.commentId;
            const replyToUser = replyBtn.dataset.replyToUser;
            const replyForm = document.querySelector('#d_reply' + commentId);

            replyForm.closest('div').classList.remove('d-none');
            replyForm.querySelector('input[name="reply_to_user"]').value = replyToUser;
        }

        if(e.target.classList.contains('reply_submit_btn')) {
            const replyForm = e.target.closest('form');
            const replyArea = replyForm.querySelector('.reply_area');
            const replyAlert = replyForm.querySelector('.reply_alert');
    
            if(replyArea.value == '') {
                replyAlert.innerHTML = 'コメントを入力してください';
            } else {
                const replySubmitBtn = e.target;
                const replyToCommentId = replySubmitBtn.dataset.commentId;

                document.getElementById('d_reply' + replyToCommentId).submit();
            }
        }

        if(e.target.classList.contains('comment_del_btn')) {
            const deleteBtn = e.target.closest('button');
            const commentId = deleteBtn.dataset.commentId;

            const deleteExe = document.querySelector('.delete_exe');
            deleteExe.addEventListener('click', function(){
                document.getElementById('comment_del_' + commentId).submit();
            });
        }

        if(e.target.classList.contains('reply_del_btn')) {
            const deleteBtn = e.target.closest('button');
            const replyId = deleteBtn.dataset.replyId;

            const deleteExe = document.querySelector('.delete_exe');
            deleteExe.addEventListener('click', function(){
                document.getElementById('reply_del_' + replyId).submit();
            });
        }
    });
}

const commentSubmitBtn = document.querySelector('.comment_submit_btn');
if(commentSubmitBtn) {
    commentSubmitBtn.addEventListener('click', function() {
        const commentArea = document.querySelector('.comment_area');
        const commentAlert = document.querySelector('.comment_alert');

        if(commentArea.value == '') {
            commentAlert.innerHTML = 'コメントを入力してください';
        } else {
            document.querySelector('#d_comment').submit();
        }
    });
}


/* fetch api */
// 日報作成 /////////////////////////
const workdateForm = document.querySelector('.d_work_date');
const restStartInput = document.querySelector('.d_rest_start');
const restEndInput   = document.querySelector('.d_rest_end');
const restCheck = document.querySelector('#d_rest_check');

if(workdateForm) {
    const workDataGetUrl = workdateForm.dataset.getUrl;
    const dailyError = document.querySelector('.daily_error');
    const dateChangeSpinner = document.querySelector('.date_change_spinner');
    // 編集モードでは自身の日報IDを送信し、サーバが重複チェックから除外できるようにする
    const currentDailyIdInput = document.querySelector('input[name="current_daily_id"]');
    const currentDailyId = currentDailyIdInput ? currentDailyIdInput.value : null;



    // 日付を変更したら、その日のデータを取得する
    function updateDailyData() {
        const workdateValue = workdateForm.value;
        dailyError.innerHTML = '';

        dateChangeSpinner.classList.remove('d-none');

        const payload = {
            date: workdateValue,
            rest_start: restStartInput.value,
            rest_end: restEndInput.value,
        };
        if (currentDailyId) {
            payload.daily_id = currentDailyId;
        }

        fetch(workDataGetUrl, {
                    cache: 'no-store',
                    method: 'POST',
                    headers: {'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
                    body: JSON.stringify(payload),
        })
            .then(responce => responce.json())
            .then(res => {
                // console.log(res);
                dateChangeSpinner.classList.add('d-none');

                if(res['daily_check']) {
                    dailyError.innerHTML = '※この日付の日報データはすでに作成されています。提出済みまたは下書きのデータを編集するか、削除してから新しく作成してください。';
                }
                // 申請済み時間有休
                const leaveNone = document.querySelector('.leave_none');
                const leave1 = document.querySelector('.leave1');
                const leave1Start = document.querySelector('input[name="d_leave1_start"]');
                const leave1End = document.querySelector('input[name="d_leave1_end"]');
                const leave1Time = document.querySelector('input[name="d_leave1_time"]');
                const leave1Paid = document.querySelector('input[name="d_leave1_type"]');
                const leave2 = document.querySelector('.leave2');
                const leave2Start = document.querySelector('input[name="d_leave2_start"]');
                const leave2End = document.querySelector('input[name="d_leave2_end"]');
                const leave2Time = document.querySelector('input[name="d_leave2_time"]');
                const leave2Paid = document.querySelector('input[name="d_leave2_type"]');

                if(res['is_today_leave'] == false) {
                    leaveNone.innerHTML = '申請なし';
                    leave1.innerHTML = '';
                    leave1Start.value = '';
                    leave1End.value = '';
                    leave1Time.value = '';
                    leave1Paid.value = '';
                    leave2.innerHTML = '';
                    leave2.innerHTML = '';
                    leave2Start.value = '';
                    leave2End.value = '';
                    leave2Time.value = '';
                    leave2Paid.value = '';

                } else {
                    leaveNone.innerHTML = '';

                    if(typeof res['today_leave'][0] != 'undefined') {
                        leave1.innerHTML = res['today_leave'][0]['type_name'] + '：' + res['today_leave'][0]['start'] + '～' + res['today_leave'][0]['end'] + '(' + res['today_leave'][0]['time'] + ')';
                        leave1Start.value = res['today_leave'][0]['start'] ?? '';
                        leave1End.value = res['today_leave'][0]['end'] ?? '';
                        leave1Time.value = res['today_leave'][0]['minutes'] ?? '';
                        leave1Paid.value = res['today_leave'][0]['type'] ?? '';
                    } else {
                        leave1.innerHTML = '';
                        leave1Start.value = '';
                        leave1End.value = '';
                        leave1Time.value = '';
                        leave1Paid.value = '';
                    }
                    if(typeof res['today_leave'][1] != 'undefined') {
                        leave2.innerHTML = '、' + res['today_leave'][1]['type_name'] + '：' + res['today_leave'][1]['start'] + '～' + res['today_leave'][1]['end'] + '(' + res['today_leave'][1]['time'] + ')';
                        leave2Start.value = res['today_leave'][1]['start'] ?? '';
                        leave2End.value = res['today_leave'][1]['end'] ?? '';
                        leave2Time.value = res['today_leave'][1]['minutes'] ?? '';
                        leave2Paid.value = res['today_leave'][1]['type'] ?? '';
                    } else {
                        leave2.innerHTML = '';
                        leave2Start.value = '';
                        leave2End.value = '';
                        leave2Time.value = '';
                        leave2Paid.value = '';
                    }
                }

                // 申請済み残業
                const overtimeNone = document.querySelector('.overtime_none');
                const overtime1 = document.querySelector('.overtime1');
                const overtimeStart1 = document.querySelector('input[name="d_overtime1_start"]');
                const overtimeEnd1 = document.querySelector('input[name="d_overtime1_end"]');
                const overtime2 = document.querySelector('.overtime2');
                const overtimeStart2 = document.querySelector('input[name="d_overtime2_start"]');
                const overtimeEnd2 = document.querySelector('input[name="d_overtime2_end"]');
                let overtimeTotalCalc = 0;

                
                if(res['overtime_total'] == 0) {
                    overtimeNone.innerHTML = '申請なし';
                    overtime1.innerHTML = '';
                    overtimeStart1.value =  '';
                    overtimeEnd1.value =  '';
                    overtime2.innerHTML = '';
                    overtime2.innerHTML = '';
                    overtimeStart2.value = '';
                    overtimeEnd2.value = '';
                } else {
                    overtimeNone.innerHTML = '';

                    if(typeof res['overtime_request'][0] != 'undefined') {
                        overtime1.innerHTML = res['overtime_request'][0]['start'] + '～' + res['overtime_request'][0]['end'] + '(' + res['overtime_request'][0]['time'] + ')';
                        overtimeStart1.value = res['overtime_request'][0]['start'] ?? '';
                        overtimeEnd1.value = res['overtime_request'][0]['end'] ?? '';

                        overtimeTotalCalc += res['overtime_request'][0]['minutes'];
                    } else {
                        overtime1.innerHTML = '';
                        overtimeStart1.value =  '';
                        overtimeEnd1.value =  '';
                    }
                    if(typeof res['overtime_request'][1] != 'undefined') {
                        overtime2.innerHTML = '、' + res['overtime_request'][1]['start'] + '～' + res['overtime_request'][1]['end'] + '(' + res['overtime_request'][1]['time'] + ')';
                        overtimeStart2.value = res['overtime_request'][1]['start'] ?? '';
                        overtimeEnd2.value = res['overtime_request'][1]['end'] ?? '';

                        overtimeTotalCalc += res['overtime_request'][1]['minutes'];
                    } else {
                        overtime2.innerHTML = '';
                        overtimeStart2.value = '';
                        overtimeEnd2.value = '';
                    }
                }

                const overtimeShow = document.querySelector('#d_overtime_time');
                const overtimeHidden = document.querySelector('input[name="d_overtime_time"]');

                let overtimeHours = Math.floor(overtimeTotalCalc / 60);
                let overtimeMinutes = overtimeTotalCalc % 60;
                let overtimeTimeFormat = overtimeHours + '時間' + overtimeMinutes + '分';
                overtimeShow.innerHTML = overtimeTimeFormat;
                overtimeHidden.value = overtimeTotalCalc;

                // 定期業務
                const regularWork = parentDailyWork.querySelectorAll('.regular_work');
                if(regularWork) {
                    regularWork.forEach(work => { // 定期業務が表示されていれば消す
                        work.remove();
                    })
                }

                if(res['today_works'] != null) {
                    let todayWorkClone;
                    let todayworkNum;
                    res['today_works'].forEach(work => {
                        switch(work['work_class']) {
                            case 0: // 受注案件の追加
                                todayWorkClone = dOrderCardTemplate.content.cloneNode(true);
                                todayworkNum = countWorkCard();
                                cardNameAssign(todayWorkClone, todayworkNum, work);
                                break;
                            case 1: // 社内業務の追加
                                todayWorkClone = dInternalCardTemplate.content.cloneNode(true);
                                todayworkNum = countWorkCard();
                                cardNameAssign(todayWorkClone, todayworkNum, work);
                                break;
                            case 2: // 顧客業務の追加
                                todayWorkClone = dCustomerCardTemplate.content.cloneNode(true);
                                todayworkNum = countWorkCard();
                                cardNameAssign(todayWorkClone, todayworkNum, work);
                                break;
                        }
                    });
                }
                inOutsideTimeCalc();
                workTypeTimeCalc();

                // 休暇取得予定
                const leaveSchedule = document.getElementById('leave_request');
                while(leaveSchedule.firstChild){
                    leaveSchedule.removeChild(leaveSchedule.firstChild);
                }

                if(res['leave_requests'] != null) {
                    const leaveNum = document.querySelector('input[name="leave_num"]');
                    leaveNum.value = res['leave_requests'].length;

                    res['leave_requests'].forEach(function(leave, index) {
                        const leaveScheduleElem = document.createElement('div');
                        let leaveScheduleContent = leave['type'] + `：` + leave['date'] + `
                            <input type="hidden" name="leave_schedule` + index + `[id]" value="` + leave['id'] + `">
                            <input type="hidden" name="leave_schedule` + index + `[leave_type]" value="` + leave['type_id'] + `">
                            <input type="hidden" name="leave_schedule` + index + `[leave_date]" value="` + leave['date'] +`">
                            `;
                        leaveScheduleElem.innerHTML = leaveScheduleContent;
                        leaveSchedule.appendChild(leaveScheduleElem);
                    });
                } else {
                    leaveSchedule.innerHTML = '休暇取得予定はありません';
                }

                if(dLeave1Start.value != '' && dLeave1End.value != ''){
                    dailyWorkingTimeCal();
                }
                if(dLeave2Start.value != '' && dLeave2End.value != ''){
                    dailyWorkingTimeCal();
                }
            })
            .catch(error => {
                // console.log(error);
            });
    };

    workdateForm.addEventListener('change', updateDailyData);
    restStartInput.addEventListener('change', updateDailyData);
    restEndInput.addEventListener('change', updateDailyData);

    restCheck.addEventListener('change', function() {
        if (restCheck.checked) {
            // 休憩なしの場合は空文字を送る
            restStartInput.value = '';
            restEndInput.value = '';
        } else {
            // 必要に応じてデフォルト時間をセット
            restStartInput.value = '12:00';
            restEndInput.value = '13:00';
        }

        // データ更新
        updateDailyData();
    });
}





// 送信確認モーダル

const confirmBtn = document.getElementById('d_confirm');
const validateAlert = document.querySelector('.validate_alert');

if(confirmBtn) {
    const confirmUrl = confirmBtn.dataset.confirmUrl;

    // 送信確認
    confirmBtn.addEventListener('click', function () {
        document.querySelector('.daily_confirm_error').innerHTML = '';
        document.querySelector('.daily_spinner').classList.remove('d-none');
        document.querySelector('.daily_confirm').classList.add('d-none');
        validateAlert.classList.add('d-none');
        dailySubmitBtn.disabled = true;

        const form = document.getElementById('d_form');
        const formData = new FormData(form);
        // console.log(...formData);

        fetch(confirmUrl, {
            method: 'POST',
            headers: {'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
            body: formData
        })
            .then(response => response.json())
            .then(res => {
                // console.log(res);
                document.querySelector('.daily_spinner').classList.add('d-none');

                if(res['state'] == 'error') {
                    document.querySelector('.daily_confirm_error').innerHTML = res['msg'];

                } else {
                    document.querySelector('.daily_confirm').classList.remove('d-none');

                    var validateMsgElem = '';
                    res['validate'].forEach(function(msg) {
                        if(msg != null) {
                            validateMsgElem += '<li>' + msg + '</li>';
                        }
                    });

                    if(validateMsgElem != ''){
                        validateAlert.classList.remove('d-none');
                        validateAlert.innerHTML = validateMsgElem;
                    } else {
                        dailySubmitBtn.disabled = false;
                    }
                    
                    document.querySelector('.m_work_date').innerHTML = '【勤務日付】' + res['d_work_date'];
                    document.querySelector('.m_working_time').innerHTML = '【勤務時刻】' + res['d_work_start'] + '～' + res['d_work_end'] + '(' + res['d_working_time'] + ')';
                    if(res['working_system']==1){
                        document.querySelector('.m_core_time').innerHTML = 'コアタイム<span class="ms-3">' + res['d_core_time'] + '</span>';
                        document.querySelector('.m_flex_time').innerHTML = 'フレキシブルタイム<span class="ms-3">' + res['d_flex_time'] + '</span>';
                    }
                    document.querySelector('.m_outside_time').innerHTML = res['d_outside_time'];
                    document.querySelector('.m_inside_time').innerHTML = res['d_inside_time'];
                    document.querySelector('#m_nextday_schedule').innerHTML = res['nextday_schedule'] ? '<div>' + res['nextday_schedule'].replace(/\r?\n/g, '<br>') + '</div><br>' : '<div>予定なし</div><br>';

                    var leaveElem = '';
                    if(res['d_leave1_start'] != null && res['d_leave1_end'] != null) {
                        leaveElem += '<div>' + res['d_leave1_type'] + '<span class="ms-3">' + res['d_leave1_start'] + '～' + res['d_leave1_end'] + '(' + res['leave1_time'] + ')</span></div>';
                    }
                    if(res['d_leave2_start'] != null && res['d_leave2_end'] != null) {
                        leaveElem += '<div>' + res['d_leave2_type'] + '<span class="ms-3">' + res['d_leave2_start'] + '～' + res['d_leave2_end'] + '(' + res['leave2_time'] + ')</span></div>';              
                    }
                    document.querySelector('.m_leave_time').innerHTML = leaveElem;

                    var overtimeElem = '';
                    if(res['d_overtime1_start'] != null && res['d_overtime1_end'] != null) {
                        overtimeElem = '残業時間<span class="ms-3">' + res['d_overtime1_start'] + '～' + res['d_overtime1_end'] + '</span>';

                        if(res['d_overtime2_start'] != null && res['d_overtime2_end'] != null) {
                            overtimeElem += '、' + res['d_overtime2_start'] + '～' + res['d_overtime2_end'];
                        }
                        overtimeElem += '(' + res['d_overtime_time'] + ')';
                    }
                    document.querySelector('.m_overtime_time').innerHTML = overtimeElem;

                    // 業務報告
                    const modalOutsideWork = document.getElementById('m_outside_work');
                    while(modalOutsideWork.firstChild){
                        modalOutsideWork.removeChild(modalOutsideWork.firstChild);
                    }
                    const modalInsideWork = document.getElementById('m_inside_work');
                    while(modalInsideWork.firstChild){
                        modalInsideWork.removeChild(modalInsideWork.firstChild);
                    }

                    if(res['work_array']) {
                        res['work_array'].forEach((work) => {
                            const workElem = document.createElement('div');
                            var workElemContent = `
                            <div>` + work['start'] + `～` + work['end'] + `<span class="ms-3">` + work['time'] + `</span></div>
                            <div>業務：
                            `;

                            if(work['project'] != null) {
                                workElemContent += '<span class="me-3">' + work['project'] + '</span>';
                            }
                            if(work['customer'] != null) {
                                workElemContent += '<span class="me-3">' + work['customer'] + '</span>';
                            }

                            workElemContent += work['content'] + '</div>';

                            if(work['detail'] != null) {
                                workElemContent += '<div>' + work['detail'].replace(/\r?\n/g, '<br>') + '</div>';
                            }

                            workElem.innerHTML = workElemContent + '<br>';

                            if(work['is_outside'] == 1){
                                modalOutsideWork.appendChild(workElem);
                            } else {
                                modalInsideWork.appendChild(workElem);
                            }
                        });
                    }

                    if(modalOutsideWork.childElementCount < 1) {
                        modalOutsideWork.innerHTML = '<div>業務なし</div><br>';
                    }
                    if(modalInsideWork.childElementCount < 1) {
                        modalInsideWork.innerHTML = '<div>業務なし</div><br>';
                    }

                    // 納期一覧
                    const myProjectNum = res['project_num'];
                    const modalMyProject = document.getElementById('m_my_project');
                    while(modalMyProject.firstChild){
                        modalMyProject.removeChild(modalMyProject.firstChild);
                    }
                    
                    if(myProjectNum > 0){
                        for(let i = 0; i <= myProjectNum; i++) {
                            if(res['my_project' + i]){
                                const myProjectRes = res['my_project' + i];
                                const myProjectElem = document.createElement('div');
                                myProjectElem.innerHTML = `
                                    <div>業務：` + myProjectRes['customer'] + ' / ' + myProjectRes['project'] + `</div>
                                    <div>社内納期：` + myProjectRes['own_deadline'] + `<span class="ms-3">客先納期：` + myProjectRes['scheduled_delivery'] + `</span></div>
                                    <div>社内納期ホウレンソウ担当者：` + myProjectRes['own_reporter'] + `</div>
                                    <div>客先納期ホウレンソウ営業担当者：` + myProjectRes['customer_reporter'] + `</div><br>
                                    `;
        
                                modalMyProject.appendChild(myProjectElem);
                            }
                        }
                    } else {
                        modalMyProject.innerHTML = '<div>案件なし</div><br>';
                    }

                    // 懸念案件
                    const worryProjectNum = res['worry_project_num'];
                    const modalWorryProject = document.getElementById('m_worry_project');
                    while(modalWorryProject.firstChild) {
                        modalWorryProject.removeChild(modalWorryProject.firstChild);
                    }

                    if(worryProjectNum > 0) {
                        for(let i = 0; i <= worryProjectNum; i++) {
                            if(res['worry_project' + i]) {
                                const worryProjectRes = res['worry_project' + i];
                                const worryProjectElem = document.createElement('div');
                                const worryProjectNote = worryProjectRes['note'] != null ? `<div>備考：` + worryProjectRes['note'].replace(/\r?\n/g, '<br>') + `</div><br>` : `<br>`;

                                worryProjectElem.innerHTML = `<div>業務：` + worryProjectRes['customer'] + ' / ' + worryProjectRes['project'] + `</div>` + worryProjectNote;
                                modalWorryProject.appendChild(worryProjectElem);
                            }
                        }
                        if(modalWorryProject.innerHTML == '') {
                            modalWorryProject.innerHTML = '<div>案件なし</div><br>';
                        }
                    } else {
                        modalWorryProject.innerHTML = '<div>案件なし</div><br>';
                    }

                    // 休暇一覧
                    const leaveNum = res['leave_num'];
                    const modalLeaveSchedule = document.getElementById('m_leave_schedule');
                    while(modalLeaveSchedule.firstChild) {
                        modalLeaveSchedule.removeChild(modalLeaveSchedule.firstChild);
                    }

                    if(leaveNum > 0) {
                        for(let i = 0; i <= leaveNum; i++) {
                            if(res['leave_schedule' + i]) {
                                const leaveScheduleRes = res['leave_schedule' + i];
                                const leaveScheduleElem = document.createElement('div');
                                leaveScheduleElem.innerHTML = `
                                    <div>` + leaveScheduleRes['type_name'] + `: ` + leaveScheduleRes['leave_date'] + `</div>
                                    `;

                                modalLeaveSchedule.appendChild(leaveScheduleElem);
                            }
                        }
                    } else {
                        modalLeaveSchedule.innerHTML = '<div>予定なし</div><br>';
                    }
                }
            })
            .catch(error => {
            });
    });
}

// 日報一覧 /////////////////////////
let dailyId;
const dailyBody = document.querySelector('.daily_body');

// 承認モーダル
if(dailyBody) {
    const modalUrl = dailyBody.dataset.modalUrl;

    dailyBody.addEventListener('click', (e) => {
        document.querySelector('.daily_spinner').classList.remove('d-none');
        document.querySelector('.daily_approval').classList.add('d-none');
        let comment = document.querySelector('.daily_comment');
        comment.value = '';
    
        if(e.target.classList.contains('approval_modal')) {
            dailyId = e.target.dataset.dailyId;
            document.querySelector('.daily_approval_text').innerHTML = '承認する';
            document.querySelector('.daily_reject_text').innerHTML = 'コメントする';
            document.querySelector('#m_approval').classList.remove('d-none');
            document.querySelector('#m_approval').disabled = false;
            document.querySelector('#m_comment').classList.remove('d-none');
            document.querySelector('#m_comment').disabled = false;
    
            const commentAlert = document.querySelector('.comment_alert');
            commentAlert.innerHTML = '';
    
            fetch(modalUrl, {
                cache: 'no-store',
                method: 'POST',
                headers: {'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content}, // CSRFトークン対策
                body: JSON.stringify({ 
                        id: dailyId,
                    }),
            })
                .then(response => response.json())
                .then(res => {
                    document.querySelector('.daily_spinner').classList.add('d-none');
                    document.querySelector('.daily_approval').classList.remove('d-none');
    
                    document.querySelector('.d_approval_name').innerHTML = res['department'] + '<span class="ms-3">'  + res['user']['last_name'] + res['user']['first_name'] + 'です。</span>';
                    document.querySelector('.d_approval_work_date').innerHTML = '【勤務日付】' + res['work_date'];
                    if (res['start'] != null && res['end'] != null && res['working_time'] != null) {
                        document.querySelector('.d_approval_working_time').innerHTML = 
                            '【勤務時刻】' + res['start'] + '～' + res['end'] + '(' + res['working_time'] + ')';
                    } else {
                        document.querySelector('.d_approval_working_time').innerHTML = '';
                    }
                    if(res['working_system'] == 1 || res['working_system'] == null){
                        document.querySelector('.d_approval_core_time').innerHTML = 'コアタイム<span class="ms-3">' + res['core_Time'] + '</span>';
                        document.querySelector('.d_approval_flex_time').innerHTML = 'フレキシブルタイム<span class="ms-3">' + res['flex_Time'] + '</span>';
                    }
                    // 時間休暇・外出・遅刻・早退
                    var leaveElem = '';
                    if(res['leave1_start'] != null && res['leave1_end'] != null) {
                        leaveElem += '<div>' + res['leave1_paid'] + '<span class="ms-3">' + res['leave1_start'] + '～' + res['leave1_end'] + '(' + res['leave1_time'] + ')</span></div>';
                    }
                    if(res['leave2_start'] != null && res['leave2_end'] != null) {
                        leaveElem += '<div>' + res['leave2_paid'] + '<span class="ms-3">' + res['leave2_start'] + '～' + res['leave2_end'] + '(' + res['leave2_time'] + ')</span></div>';
                    }
                    document.querySelector('.d_approval_leave_time').innerHTML = leaveElem;
    
                    // 残業
                    var overtimeElem = '';
                    if(res['overtime1_start'] != null && res['overtime1_end'] != null) {
                        overtimeElem = '残業時間<span class="ms-3">' + res['overtime1_start'] + '～' + res['overtime1_end'] + '</span>';

                        if(res['overtime2_start'] != null && res['overtime2_end'] != null) {
                            overtimeElem += '、' + res['overtime2_start'] + '～' + res['overtime2_end'];
                        }
                        overtimeElem += '(' + res['overtime_time'] + ')';
                    }
                    document.querySelector(('.d_approval_overtime_time')).innerHTML = overtimeElem;
    
                    document.querySelector('#d_approval_nextday_schedule').innerHTML = res['nextday_schedule'] ? `<div>` + res['nextday_schedule'].replace(/\r?\n/g, '<br>') + `</div><br>` : '<div>予定なし</div><br>';
    
                    // 業務報告
                    document.querySelector('.d_approval_outside_time').innerHTML = res['outside_time'];
                    document.querySelector('.d_approval_inside_time').innerHTML = res['inside_time'];
    
                    const modalOutsideWork = document.getElementById('d_approval_outside_work');
                    while(modalOutsideWork.firstChild){
                        modalOutsideWork.removeChild(modalOutsideWork.firstChild);
                    }
                    const modalInsideWork = document.getElementById('d_approval_inside_work');
                    while(modalInsideWork.firstChild){
                        modalInsideWork.removeChild(modalInsideWork.firstChild);
                    }
    
                    res['daily_work'].forEach(function(work) {
                        const workProject = work['project'] ? work['project']['customer_name'] + ' / ' + work['project']['project_name'] : '';
                        const workElem = document.createElement('div');
                        var workElemContent = `
                                <div>` + work['start_at'] + `～` + work['end_at'] + `<span class="ms-3">` + work['work_total'] + `</span></div>
                                <div>業務：` + workProject + `<span class="ms-3">` + work['content']['daily_work_content'] + `</span></div>
                                `;
    
                        if(work['work_detail'] != null) {
                            workElemContent += `<div>` + work['work_detail'].replace(/\r?\n/g, '<br>') + `</div>`;
                        }
                        workElem.innerHTML = workElemContent + '<br>';
    
                        if(work['content']['is_outside'] == 1){
                            modalOutsideWork.appendChild(workElem);
                        } else {
                            modalInsideWork.appendChild(workElem);
                        }
    
                    });
    
                    if(modalOutsideWork.childElementCount < 1) {
                        modalOutsideWork.innerHTML = '<div>業務なし</div><br>';
                    }
                    if(modalInsideWork.childElementCount < 1) {
                        modalInsideWork.innerHTML = '<div>業務なし</div><br>';
                    }
    
                    // 納期一覧
                    const modalMyProject = document.getElementById('d_approval_my_project');
                    while(modalMyProject.firstChild){
                        modalMyProject.removeChild(modalMyProject.firstChild);
                    }
                    
                    if(res['my_project']){
                        res['my_project'].forEach(function(project) {
                            const myProjectElem = document.createElement('div');
                            myProjectElem.innerHTML = `
                                <div>業務：` + project['customer'] + ' / ' + project['project'] + `</div>
                                <div>社内納期：` + project['own_deadline'] + `<span class="ms-3">客先納期：` + project['scheduled_delivery'] + `</span></div>
                                <div>社内納期ホウレンソウ担当者：` +project['own_reporter_name'] + `</div>
                                <div>客先納期ホウレンソウ営業担当者` + project['customer_reporter_name'] + `</div><br>
                                `;
    
                            modalMyProject.appendChild(myProjectElem);
                        });
                    } else {
                        modalMyProject.innerHTML = '<div>案件なし</div><br>';
                    }
    
                    // 懸念案件
                    const modalWorryProject = document.getElementById('d_approval_worry_project');
                    while(modalWorryProject.firstChild) {
                        modalWorryProject.removeChild(modalWorryProject.firstChild);
                    }
    
                    if(res['worry_project']) {
                        res['worry_project'].forEach(function(project) {
                            const worryProjectElem = document.createElement('div');
                            const worryProjectNote = project['note'] != null ? `<div>備考：` + project['note'].replace(/\r?\n/g, '<br>') + `</div><br>` : `<br>`;
                            worryProjectElem.innerHTML = `<div>業務：` + project['customer'] + ' / ' + project['project'] + `</div>` + worryProjectNote;

                            modalWorryProject.appendChild(worryProjectElem);
                        });
                    } else {
                        modalWorryProject.innerHTML = '<div>案件なし</div><br>';
                    }
    
                    // 休暇一覧
                    const modalLeaveSchedule = document.getElementById('d_approval_leave_schedule');
                    while(modalLeaveSchedule.firstChild) {
                        modalLeaveSchedule.removeChild(modalLeaveSchedule.firstChild);
                    }
    
                    if(res['leave_schedule']) {
                        res['leave_schedule'].forEach(function(leave) {
                            const leaveScheduleElem = document.createElement('div');
                            leaveScheduleElem.innerHTML = `
                                <div>` + leave['leave_name'] + `: ` + leave['leave_date'] + `</div>
                                `;
    
                                modalLeaveSchedule.appendChild(leaveScheduleElem);
                        });
                    } else {
                        modalLeaveSchedule.innerHTML = '<div>予定なし</div><br>';
                    }
    
                })
                .catch(error => {
                });
        }
    });
}

const approvalModal = document.querySelector('#approvalModal');
if(approvalModal) {
    const comment = approvalModal.querySelector('.daily_comment');
    const approvalText = approvalModal.querySelector('.daily_approval_text');
    const approvalSpinner = approvalModal.querySelector('.daily_approval_spinner');
    const rejectText = approvalModal.querySelector('.daily_reject_text');
    const rejectSpinner = approvalModal.querySelector('.daily_reject_spinner');
    const mApprovalBtn = approvalModal.querySelector('#m_approval');
    const mCommentBtn = approvalModal.querySelector('#m_comment');
    const approvalUrl = approvalModal.dataset.approvalUrl;
    const dailyAuth = approvalModal.dataset.dailyAuth;


    approvalModal.addEventListener('click', (e) => {
        // 承認
        if(e.target.classList.contains('m_approval') || e.target.closest('button').classList.contains('m_approval')) {

            if (!approvalText || !approvalSpinner || !mCommentBtn || !mApprovalBtn) return; // nullチェック

            approvalText.classList.add('d-none');
            approvalSpinner.classList.remove('d-none');
            mCommentBtn.classList.add('d-none');

            fetch(approvalUrl, {
                cache: 'no-store',
                method: 'POST',
                headers: { 'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content}, // CSRFトークン対策
                body: JSON.stringify({ 
                    id: dailyId,
                    approval: 1,
                    auth_type: dailyAuth,
                    comment: comment.value
                }),
            })
                .then(response => response.json())
                .then(res => {
                    document.querySelector('.daily_approval_text').classList.remove('d-none');
                    document.querySelector('.daily_approval_spinner').classList.add('d-none');
                    document.querySelector('.daily_approval_text').innerHTML = res['result'];
                    document.querySelector('#m_approval').disabled = true;
    
                    if(document.querySelector('td[data-daily-id="' + dailyId + '"]')) {
                        let color;
                        const state = res['state_name'];
                        switch (res['state_id']) {
                            case 0:
                                color = 'bg-secondary';
                                break;
                            case 2:
                                color = 'bg-success';
                                break;
                            default:
                                color = 'bg-danger';
                        }
                        document.querySelector('td[data-daily-id="' + dailyId + '"]').innerHTML = '<span class="px-2 py-1 badge ' + color + '">' + state + '</span>';
                    }

                    // タイムカード画面から承認したとき
                    if(res['auth_type'] == 'labor') {
                        if(document.querySelector('td[data-lb-daily-id="' + dailyId + '"]')) {
                            document.querySelector('td[data-lb-daily-id="' + dailyId + '"]').innerHTML = '<i class="bi bi-check-circle-fill text-success"></i>'
                        }
                    }
                    if(res['auth_type'] == 'manager') {
                        if(document.querySelector('td[data-mg-daily-id="' + dailyId + '"]')) {
                            document.querySelector('td[data-mg-daily-id="' + dailyId + '"]').innerHTML = '<i class="bi bi-check-circle-fill text-success"></i>'
                        }
                    }

                    $('#approvalModal').modal('hide');
                })
                .catch(error => {
                    document.querySelector('.daily_approval_text').classList.remove('d-none');
                    document.querySelector('.daily_approval_spinner').classList.add('d-none');
                    document.querySelector('.daily_approval_text').innerHTML = '通信エラー';
                    document.querySelector('#m_approval').disabled = true;
                });
        }
    
        // コメント
        if(e.target.classList.contains('m_comment') || e.target.closest('button').classList.contains('m_comment')) {
             if (!comment || !rejectText || !rejectSpinner || !mApprovalBtn || !mCommentBtn) return; // nullチェック
            if(comment.value == '') {
                const commentAlert = document.querySelector('.comment_alert');
                commentAlert.innerHTML = 'コメントを入力してください';
            } else {
                rejectText.classList.add('d-none');
                rejectSpinner.classList.remove('d-none');
                mApprovalBtn.classList.add('d-none');
                
                fetch(approvalUrl, {
                    cache: 'no-store',
                    method: 'POST',
                    headers: {'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content}, // CSRFトークン対策
                    body: JSON.stringify({ 
                        id: dailyId,
                        approval: null,
                        auth_type: dailyAuth,
                        comment: comment.value
                    }),
                })
                    .then(response => response.json())
                    .then(res => {
                        document.querySelector('.daily_reject_text').classList.remove('d-none');
                        document.querySelector('.daily_reject_spinner').classList.add('d-none');
                        document.querySelector('.daily_reject_text').innerHTML = res['result'];
                        document.querySelector('#m_comment').disabled = true;

                        $('#approvalModal').modal('hide');
                    })
                    .catch(error => {
                        document.querySelector('.daily_approval_text').classList.remove('d-none');
                        document.querySelector('.daily_approval_spinner').classList.add('d-none');
                        document.querySelector('.daily_approval_text').innerHTML = '通信エラー';
                        document.querySelector('#m_approval').disabled = true;
                    });
            }
        }
    });
}

// 日報詳細 /////////////////////////
// 承認 or 取消
const approvalBtn = document.querySelector('#d_approval');
const dailyApproval = document.querySelector('.daily_approval');
const btnText = document.querySelector('.daily_approval_text');
const btnSpinner = document.querySelector('.daily_approval_spinner');
if(approvalBtn) {
    const approvalUrl = dailyApproval.dataset.approvalUrl;
    const dailyId = dailyApproval.dataset.dailyId;
    const authType = dailyApproval.dataset.authType;

    approvalBtn.addEventListener('click', function() {
        btnText.classList.add('d-none');
        btnSpinner.classList.remove('d-none');
        const approvalNum = approvalBtn.value;
    
        fetch(approvalUrl, {
            cache: 'no-store',
            method: 'POST',
            headers: {'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content}, // CSRFトークン対策
            body: JSON.stringify({ 
                id: dailyId,
                approval: approvalNum,
                auth_type: authType
            }),
        })
            .then(response => response.json())
            .then(res => {
                btnSpinner.classList.add('d-none');
                btnText.classList.remove('d-none');

                if(approvalNum == 1) {
                    btnText.innerHTML = '承認取消';
                    approvalBtn.classList.remove('btn-primary');
                    approvalBtn.classList.add('btn-secondary');
                    approvalBtn.value = 0;
                } else {
                    btnText.innerHTML = '承認する';
                    approvalBtn.classList.remove('btn-secondary');
                    approvalBtn.classList.add('btn-primary');
                    approvalBtn.value = 1;
                }

                let color;
                const state = res['state_name'];
                switch (res['state_id']) {
                    case 0:
                        color = 'bg-secondary';
                        break;
                    case 2:
                        color = 'bg-success';
                        break;
                    default:
                        color = 'bg-danger';

                }

                const dailyState = document.querySelector('.daily_state');
                dailyState.innerHTML = '<span class="p-2 badge ms-sm-3 px-md-4 ' + color + '">' + state + '</span>';
    
            })
            .catch(error => {
                btnSpinner.classList.add('d-none');
                btnText.classList.remove('d-none');
                btnText.innerHTML = '通信エラー';
                document.querySelector('#d_approval').disabled = true;
            });
    });
}
