-- sfa.users をテーブルから sysad_hub.users への更新可能ビューへ置換する
-- 1) sfa.users への入力FK制約（23本）を削除
ALTER TABLE `auth_type_user` DROP FOREIGN KEY `auth_type_user_user_id_foreign`;
ALTER TABLE `comments` DROP FOREIGN KEY `comments_reply_to_user_foreign`;
ALTER TABLE `comments` DROP FOREIGN KEY `comments_user_id_foreign`;
ALTER TABLE `dailies` DROP FOREIGN KEY `dailies_user_id_foreign`;
ALTER TABLE `leave_infos` DROP FOREIGN KEY `leave_infos_user_id_foreign`;
ALTER TABLE `leave_logs` DROP FOREIGN KEY `leave_logs_action_user_id_foreign`;
ALTER TABLE `leave_requests` DROP FOREIGN KEY `leave_requests_confirmed1_by_foreign`;
ALTER TABLE `leave_requests` DROP FOREIGN KEY `leave_requests_confirmed2_by_foreign`;
ALTER TABLE `leave_requests` DROP FOREIGN KEY `leave_requests_user_id_foreign`;
ALTER TABLE `monthly_work_infos` DROP FOREIGN KEY `monthly_work_infos_user_id_foreign`;
ALTER TABLE `overtime_logs` DROP FOREIGN KEY `overtime_logs_action_user_id_foreign`;
ALTER TABLE `overtime_requests` DROP FOREIGN KEY `overtime_requests_confirmed1_by_foreign`;
ALTER TABLE `overtime_requests` DROP FOREIGN KEY `overtime_requests_confirmed2_by_foreign`;
ALTER TABLE `overtime_requests` DROP FOREIGN KEY `overtime_requests_user_id_foreign`;
ALTER TABLE `projects` DROP FOREIGN KEY `projects_customer_reporter_foreign`;
ALTER TABLE `projects` DROP FOREIGN KEY `projects_own_reporter_foreign`;
ALTER TABLE `project_delivery_logs` DROP FOREIGN KEY `project_delivery_logs_changed_by_foreign`;
ALTER TABLE `project_target` DROP FOREIGN KEY `project_target_user_id_foreign`;
ALTER TABLE `timecards` DROP FOREIGN KEY `timecards_approval_labor_by_foreign`;
ALTER TABLE `timecards` DROP FOREIGN KEY `timecards_approval_manager_by_foreign`;
ALTER TABLE `timecards` DROP FOREIGN KEY `timecards_user_id_foreign`;
ALTER TABLE `timecard_logs` DROP FOREIGN KEY `timecard_logs_action_user_id_foreign`;
ALTER TABLE `worry_projects` DROP FOREIGN KEY `worry_projects_user_id_foreign`;

-- 2) sfa.users テーブルを削除
DROP TABLE `users`;

-- 3) sysad_hub.users への更新可能ビューを同名で作成
CREATE VIEW `users` AS SELECT * FROM `sysad_hub`.`users`;
