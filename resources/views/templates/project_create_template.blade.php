<template id="projectEdit_addStaff">

        <div class="row">
            <div class="technicalOfficer row mb-3">
                <div class="col-3">
                    <select name="technology_charge[]" class="form-select technology_charge" id="technology_chargeid">
                        <option value="999997"></option>
                        <option value="999999">担当者未定</option>
                        @foreach($technology_users as $technology_user)
                            <option name="technologyname" value="{{ $technology_user->id }}">{{ $technology_user->full_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-3">
                    <input type="number" name="ratio[]" id="technology_ratio" class="form-control text-end ratio" min="0">
                </div>

                <div class="col-3">
                    <input type="number" name="money[]" id="technology_money" class="form-control text-end money" min="0">
                </div>

                <div class="col-3 position-relative">
                    <input type="text" name="time[]" id="technology_time" class="form-control text-end time" min="0" pattern="^[0-9:]*$">
                    <i class="bi bi-x-circle fs-5 position-absolute remove_staff" style="right: -15px; top: 50%; transform: translateY(-50%); cursor: pointer;" data-id=""></i>
                </div>
            </div>
        </div>
</template>