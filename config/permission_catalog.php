<?php

/*
|--------------------------------------------------------------------------
| Permission catalog
|--------------------------------------------------------------------------
|
| Single source of truth for every permission the CRM checks in code.
| It drives three things:
|   1. `php artisan permissions:sync` – creates missing permissions, fixes
|      misspelled names and applies the default role assignments below.
|   2. The Roles & Permissions screen – groups permissions into
|      sections → modules → action columns with readable labels.
|   3. Role defaults – a baseline that is only ever *added* to a role.
|
| Module format:  'module_key' => ['Label', [ ...permissions... ]]
|   'beat_create'                 → column picked from the suffix (_create)
|   'branch' => 'view'            → explicit column
|   'create' => ['a', 'b']        → one checkbox that grants several names
|   'expense_approve' => 'Approve'→ shown as a labelled chip in "Other"
|
| Columns: view, create, edit, show, delete, active, upload, download, template
|
*/

return [

    'guard' => 'users',

    /*
    | Misspelled / inconsistent names → proper names. The sync command renames
    | them in the database (keeping every role/user assignment); the code
    | already uses the new names.
    */
    'renames' => [
        'deparment_edit'                   => 'department_edit',
        'deparment_delete'                 => 'department_delete',
        'fielda_ctivity_report'            => 'field_activity_report',
        'customer_outstanting'             => 'customer_outstanding',
        'customer_outstanting_download'    => 'customer_outstanding_download',
        'customer_outstanting_template'    => 'customer_outstanding_template',
        'customer_outstanting_upload'      => 'customer_outstanding_upload',
        'pendding_orders'                  => 'pending_orders',
        'resignationt_change_status'       => 'resignation_change_status',
        'master-distributor_edit'          => 'master_distributor_edit',
        'claim-pdf-generate'               => 'claim_pdf_generate',
        'view-other-users-data'            => 'view_other_users_data',
        'GiftSubcategory_download'         => 'gift_subcategory_download',
        'GiftSubcategory_template'         => 'gift_subcategory_template',
        'GiftSubcategory_upload'           => 'gift_subcategory_upload',
        'machanic_customer_access'         => 'mechanic_customer_access',
        'employee_expense_report_dasboard' => 'employee_expense_report_dashboard',
        'targetvs_sales_report'            => 'target_vs_sales_report',
        'leads_staus'                      => 'leads_status',
    ],

    'sections' => [

        'dashboard' => ['Dashboard', [
            'dashboard'                  => ['Dashboard', ['dashboard_access']],
            'dealer_dashboard'           => ['Dealer Dashboard', ['dealer_dashboard' => 'view']],
            'sales_summary_dashboard'    => ['Sales Summary Dashboard', ['sales_summary_dashboard' => 'view']],
            'employee_expense_dashboard' => ['Employee Expense Dashboard', ['employee_expense_report_dashboard' => 'view']],
            'primary_sales_dashboard'    => ['Primary Sales Dashboard', ['dashboard_primary_sales_access']],
            'secondary_sales_dashboard'  => ['Secondary Sales Dashboard', ['dashboard_secondary_sales_access']],
        ]],

        'lead' => ['Lead Management', [
            'lead_management'      => ['Lead Management Menu', ['lead_management_access']],
            'lead'                 => ['Leads', ['lead_access', 'lead_upload', 'lead_template', 'lead_checkin_download' => 'Check-in Download']],
            'lead_contacts'        => ['Lead Contacts', ['lead_contacts_upload', 'lead_contacts_template']],
            'opportunities_status' => ['Opportunity Status', ['opportunities_status_access']],
            'lead_visit'           => ['Lead Visits', ['lead_visit_access']],
            'call_log'             => ['Call Log', ['call_log_download']],
        ]],

        'customer' => ['Customer Management', [
            'customer' => ['Customers', [
                'customer_access', 'customer_create', 'customer_edit', 'customer_show', 'customer_delete',
                'customer_active', 'customer_upload', 'customer_download', 'customer_template',
                'customer_login'       => 'Customer Login',
                'customer_user_create' => 'Create Customer User',
            ]],
            'distributor_customer' => ['Distributor Customers', ['distributor_customer_access']],
            'mechanic_customer' => ['Mechanic Customers', [
                'mechanic_customer_access', 'mechanic_customer_create', 'mechanic_customer_edit', 'mechanic_customer_show', 'mechanic_customer_delete', 'mechanic_customer_active', 'mechanic_customer_upload', 'mechanic_customer_download', 'mechanic_customer_template',
            ]],
            'garages_customer' => ['Garage Customers', [
                'garages_customer_access', 'garages_customer_create', 'garages_customer_edit', 'garages_customer_show', 'garages_customer_delete', 'garages_customer_active', 'garages_customer_upload', 'garages_customer_download', 'garages_customer_template',
            ]],
            'retailers_customer' => ['Retailer Customers', [
                'retailers_customer_access', 'retailers_customer_create', 'retailers_customer_edit', 'retailers_customer_show', 'retailers_customer_delete', 'retailers_customer_active', 'retailers_customer_upload', 'retailers_customer_download', 'retailers_customer_template',
            ]],
            'workshops_customer' => ['Workshop Customers', [
                'workshops_customer_access', 'workshops_customer_create', 'workshops_customer_edit', 'workshops_customer_show', 'workshops_customer_delete', 'workshops_customer_active', 'workshops_customer_upload', 'workshops_customer_download', 'workshops_customer_template',
            ]],
            'distributor' => ['Distributors', [
                'distributor_access', 'distributor_create', 'distributor_edit', 'distributor_delete', 'distributor_active',
            ]],
            'master_distributor' => ['Master Distributors', [
                'master_distributor_create', 'master_distributor_edit', 'master_distributor_show', 'master_distributor_delete',
                'master_distributor_active', 'master_distributor_import', 'master_distributor_template',
                'master_distributor_report' => 'Report',
            ]],
            'customer_type' => ['Customer Type', [
                'customertype_access', 'customertype_create', 'customertype_edit', 'customertype_show', 'customertype_delete',
                'customertype_active', 'customertype_upload', 'customertype_download', 'customertype_template',
            ]],
            'firm_type' => ['Firm Type', [
                'firmtype_access', 'firmtype_create', 'firmtype_edit', 'firmtype_show', 'firmtype_delete',
                'firmtype_active', 'firmtype_upload', 'firmtype_download', 'firmtype_template',
            ]],
            'customer_custom_field' => ['Customer Custom Fields', ['customer_custom_field_create', 'customer_custom_field_edit', 'customer_custom_field_delete']],
            'balance_confirmation'  => ['Balance Confirmation', ['customer_balance_confirmation_upload', 'generate_balance_confirmation' => 'Generate']],
            'survey'                => ['Survey', ['survey_access', 'survey_download']],
            'fields'                => ['Survey / MI Fields', ['view' => ['field_access', 'fields_access'], 'fields_edit', 'fields_delete']],
            'market_intelligence'   => ['Market Intelligence', [
                'market_intelligence_access', 'market_intelligence_create',
                'market_intelligence_report_download' => 'Report Download',
            ]],
            'dealer_appointment' => ['Dealer Appointment', [
                'dealer_appointment' => 'view', 'dealer_appointment_show', 'dealer_appointment_edit',
                'dealer_appointment_delete', 'dealer_appointment_download',
                'dealer_appointment_approve_sale_team' => 'Approve (Sales Team)',
                'dealer_appointment_approve_account'   => 'Approve (Accounts)',
                'dealer_appointment_approve_ho'        => 'Approve (HO)',
                'dealer_appointment_reject'            => 'Reject',
            ]],
            'customer_process' => ['Customer Process', ['process_access', 'process_create', 'process_edit', 'process_delete']],
            'active_process'   => ['Active Customer Process', ['active_process_create', 'active_process_delete']],
        ]],

        'address' => ['Address Management', [
            'country'  => ['Country', ['country_access', 'country_create', 'country_edit', 'country_show', 'country_delete', 'country_active', 'country_upload', 'country_download', 'country_template']],
            'state'    => ['State', ['state_access', 'state_create', 'state_edit', 'state_show', 'state_delete', 'state_active', 'state_upload', 'state_download', 'state_template']],
            'district' => ['District', ['district_access', 'district_create', 'district_edit', 'district_show', 'district_delete', 'district_active', 'district_upload', 'district_download', 'district_template']],
            'city'     => ['City', ['city_access', 'city_create', 'city_edit', 'city_show', 'city_delete', 'city_active', 'city_upload', 'city_download', 'city_template']],
            'pincode'  => ['Pincode', ['pincode_access', 'pincode_create', 'pincode_edit', 'pincode_show', 'pincode_delete', 'pincode_active', 'pincode_upload', 'pincode_download', 'pincode_template']],
        ]],

        'product' => ['Products Management', [
            'category'    => ['Category', ['category_access', 'category_create', 'category_edit', 'category_show', 'category_delete', 'category_active', 'category_upload', 'category_download', 'category_template']],
            'subcategory' => ['Sub Category', ['subcategory_access', 'subcategory_create', 'subcategory_edit', 'subcategory_show', 'subcategory_delete', 'subcategory_active', 'subcategory_upload', 'subcategory_download', 'subcategory_template']],
            'brand'       => ['Brand', ['brand_access', 'brand_create', 'brand_edit', 'brand_delete', 'brand_active', 'brand_upload', 'brand_download', 'brand_template']],
            'product'     => ['Products', ['product_access', 'product_create', 'product_edit', 'product_show', 'product_delete', 'product_active', 'product_upload', 'product_download', 'product_template']],
            'unit'        => ['Unit', ['unit_access', 'unit_create', 'unit_edit', 'unit_delete', 'unit_active', 'unit_upload', 'unit_download', 'unit_template']],
            'stock'       => ['Stock', ['stock_access', 'stock_upload', 'stock_download', 'stock_template']],
            'stock_details' => ['Stock Details', ['stockdetails_access']],
            'sap_stock'   => ['SAP Stock', ['sap_stock_access']],
            'opening_stock' => ['Opening Stock', ['opening_stock_view', 'opening_stock_import', 'opening_stock_download']],
            'branch_opening_qty' => ['Branch Opening Quantity', ['branch_opening_qty_view', 'branch_opening_qty_import', 'branch_opening_qty_download']],
            'ware_house'  => ['Warehouse', ['ware_house_access', 'ware_house_create', 'ware_house_edit', 'ware_house_delete']],
            'dealer_product' => ['Dealer Products', ['dealer_product_access']],
        ]],

        'sales' => ['Sales Management', [
            'order' => ['Orders', [
                'order_access', 'order_create', 'order_edit', 'order_show', 'order_delete', 'order_active',
                'order_upload', 'order_download', 'order_template',
                'pending_orders' => 'Pending Orders',
            ]],
            'order_scheme' => ['Order Scheme', ['orderscheme' => 'view', 'order_scheme_template']],
            'sale'  => ['Sales', ['sale_access', 'sale_create', 'sale_edit', 'sale_show', 'sale_delete', 'sale_active', 'sale_upload', 'sale_download', 'sale_template']],
            'primary_sales' => ['Primary Sales', ['primary_sales_access', 'primary_sales_upload', 'primary_sales_download', 'primary_sales_template']],
            'sales_target' => ['Sales Target (Users)', [
                'target_users_access' => 'view', 'target_users_access_create', 'target_users_access_edit', 'target_users_access_delete',
                'target_users_access_sales' => 'Sales Target List',
            ]],
            'sales_target_users'   => ['User Target Upload', ['sales_target_users_upload', 'sales_target_users_download', 'sales_target_users_template']],
            'sales_target_dealers' => ['Dealer / Distributor Target', ['sales_target_dealers_access', 'sales_target_dealers_upload', 'sales_target_dealers_download', 'sales_target_dealers_template']],
            'sales_achievement'    => ['User Sales Achievement', ['sales_achievement_upload', 'sales_achievement_download', 'sales_achievement_template']],
            'sales_dealers_achievement' => ['Dealer Sales Achievement', ['sales_dealers_achievement_upload', 'sales_dealers_achievement_download', 'sales_dealers_achievement_template']],
            'branch_wise_target' => ['Branch Wise Target', [
                'branch_wise_sales_target_access', 'branch_wise_target_upload', 'branch_wise_target_download', 'branch_wise_target_template',
            ]],
            'branch_target_achievement' => ['Branch Target Achievement', ['branch_target_achievement_upload', 'branch_target_achievement_template']],
            'primary_scheme' => ['Primary Scheme', [
                'primary_scheme' => 'view', 'primary_scheme_edit',
                'primary_scheme_report'          => 'Report',
                'primary_scheme_report_download' => 'Report Download',
            ]],
            'forecast' => ['Forecast', ['forecast_access', 'planned_forecast' => 'Planned Forecast']],
            'sop' => ['Sales & Operations Plan (SOP)', [
                'sop_create', 'sop_edit', 'sop_delete', 'sop_upload', 'sop_download',
                'verify_sop'          => 'Verify',
                'approved_sop'        => 'Approve',
                'sop_cancel'          => 'Cancel',
                'master_sop_download' => 'Master SOP Download',
            ]],
        ]],

        'tasks' => ['Tasks Management', [
            'tasks' => ['Tasks', [
                'tasks_access', 'create' => ['tasks_create', 'task_create'], 'edit' => ['tasks_edit', 'task_edit'],
                'tasks_show', 'tasks_delete', 'tasks_upload', 'tasks_download', 'tasks_template',
            ]],
            'notes' => ['Notes', [
                'notes_access', 'note_create', 'edit' => ['notes_edit', 'note_edit'], 'notes_show', 'notes_delete', 'notes_active',
            ]],
        ]],

        'beat' => ['Beat & Visits', [
            'beat'         => ['Beat', ['beat_access', 'beat_create', 'beat_edit', 'beat_show', 'beat_delete', 'beat_upload', 'beat_download', 'beat_template']],
            'beat_detail'  => ['Beat Detail', ['beatdetail_access']],
            'checkin'      => ['Check In', ['checkin_access', 'checkin_edit', 'checkin_download']],
            'visit_report' => ['Visit Report', ['visitreport_access', 'visitreport_create', 'visitreport_edit', 'visitreport_show', 'visitreport_delete', 'visitreport_upload', 'visitreport_download', 'visitreport_template']],
            'visit_type'   => ['Visit Type', ['visittype_access', 'visittype_create', 'visittype_edit', 'visittype_show', 'visittype_delete', 'visittype_active']],
            'adherence_report' => ['Adherence Report', ['adherence_report' => 'view']],
            'summary_report'   => ['Beat Summary Report', ['summary_report' => 'view']],
            'visitor_log'      => ['Visitor Log', ['visitor_log_access']],
        ]],

        'hr' => ['HR Management', [
            'hr' => ['HR Menu', ['hr_access']],
            'attendance' => ['Attendance', [
                'attendance_access', 'attendance_create', 'attendance_delete', 'attendance_download',
                'attendance_punchout'         => 'Punch Out',
                'attendance_report'           => 'Attendance Report',
                'attendance_summary_report'   => 'Summary Report',
                'attendance_summary_download' => 'Summary Download',
            ]],
            'holiday' => ['Holiday', ['holiday_access', 'holiday_edit', 'holiday_delete']],
            'leave'   => ['Leave', ['leave_access', 'leave_create', 'leave_delete', 'add_comp_off_leave' => 'Add Comp-Off']],
            'resignation' => ['Resignation', [
                'resignation_access', 'resignation_create', 'resignation_download',
                'resignation_change_status'            => 'Change Status',
                'resignation_check_list_show'          => 'Checklist View',
                'resignation_check_list_update'        => 'Checklist Update',
                'resignation_last_working_date_change' => 'Change Last Working Date',
            ]],
            'new_joining' => ['New Joining', ['new_joining_access', 'new_joining_create', 'new_joining_download']],
            'appraisal'   => ['Appraisal (PMS)', ['appraisal_pms' => 'view', 'pms_remark' => 'PMS Remark']],
            'sales_weightage' => ['Sales Weightage', ['sales_weightage' => 'view']],
            'branch' => ['Branch', ['branch' => 'view', 'branch_create', 'branch_edit', 'branch_delete', 'branch_active', 'branch_report_download' => 'Report Download']],
            'division' => ['Division', ['division' => 'view', 'division_report_download' => 'Report Download']],
            'designation' => ['Designation', ['designation' => 'view']],
            'department' => ['Department', [
                'departments' => 'view', 'department_edit', 'department_delete', 'departments_active' => 'active',
                'department_report_download' => 'Report Download',
            ]],
        ]],

        'user' => ['User Management', [
            'user' => ['Users', [
                'user_access', 'user_create', 'user_edit', 'user_show', 'user_delete', 'user_active',
                'user_upload', 'user_download', 'user_template',
                'view_other_users_data' => "View Team's Data (App)",
                'usercity_delete'       => 'Remove Assigned City',
                'profile_password_edit' => 'Change Own Password',
            ]],
            'user_app_details' => ['User App Details', ['user_app_details_access', 'mobile_app_login_details_download' => 'download']],
            'user_target'   => ['User Target', ['target_access']],
            'tours'         => ['Tours', ['tours' => 'view', 'tour_access' => 'Tour List', 'tour_create', 'tour_edit', 'tour_delete', 'tour_upload', 'tour_download', 'tour_template']],
            'city_assigned' => ['City Assignment', ['city_assigned' => 'view']],
            'reportings'    => ['Reporting Hierarchy', ['reportings_access']],
            'user_incentive'=> ['User Incentive', ['user_incentive_access', 'user_incentive_download']],
            'role'       => ['Roles', ['role_access', 'role_create', 'role_edit', 'role_show', 'role_delete', 'role_upload', 'role_download', 'role_template']],
            'permission' => ['Permissions', ['permission_access', 'permission_create', 'permission_edit', 'permission_show', 'permission_delete', 'permission_upload', 'permission_download', 'permission_template']],
        ]],

        'location' => ['Location Management', [
            'user_location' => ['User Live Location', ['user_location' => 'view']],
        ]],

        'notification' => ['Notification Management', [
            'notification' => ['Notifications', ['notification_create', 'notification_edit']],
        ]],

        'account' => ['Account Management', [
            'account' => ['Account Menu', ['account_access']],
            'expenses_type' => ['Expense Type', ['expenses_type' => 'view', 'expenses_type_create', 'expenses_type_update']],
            'expense' => ['Expenses', [
                'expense_access', 'expenses_create', 'expenses_edit', 'expenses_delete', 'expense_download',
                'expense_approve'   => 'Approve',
                'expense_reject'    => 'Reject',
                'expense_hold'      => 'Hold',
                'expense_checked'   => 'Mark Checked',
                'expense_unchecked' => 'Mark Unchecked',
            ]],
            'customer_outstanding' => ['Customer Outstanding', [
                'customer_outstanding' => 'view', 'customer_outstanding_upload', 'customer_outstanding_download', 'customer_outstanding_template',
            ]],
            'dealer_account_statement' => ['Dealer Account Statement', ['dealer_account_statement' => 'view']],
            'estimate' => ['Estimate', ['estimate_access', 'estimate_create', 'estimate_export']],
            'invoice'  => ['Invoice', ['invoice_access', 'invoice_create', 'invoice_export']],
            'payments' => ['Payments', [
                'payments_access', 'create' => ['payments_create', 'payment_create'], 'edit' => ['payments_edit', 'payment_edit'],
                'payments_show', 'payments_delete', 'payments_upload', 'payments_download', 'payments_template',
            ]],
        ]],

        'service' => ['Service Management', [
            'services' => ['Service Menu', ['services_access']],
            'serial_number_transaction' => ['Serial Number Transaction', ['serial_number_transaction' => 'view', 'serial_number_transaction_upload', 'serial_number_transaction_download']],
            'serial_number_history'     => ['Serial Number History', ['serial_number_history' => 'view', 'serial_number_history_download']],
            'complaint_type' => ['Complaint Type', ['complaint_type_access', 'complaint_type_create', 'complaint_type_edit', 'complaint_type_delete']],
            'complaint' => ['Complaints', [
                'complaint_access', 'complaint_create', 'complaint_edit', 'complaint_view' => 'show', 'complaint_download',
                'open_complaint'      => 'Open',
                'pending_complaint'   => 'Pending',
                'work_done_complaint' => 'Work Done',
                'complete_complaint'  => 'Complete',
                'close_complaint'     => 'Close',
                'cancel_complaint'    => 'Cancel',
                'add_complaint_notes' => 'Add Notes',
            ]],
            'service_bill' => ['Service Bill', [
                'service_bill_access', 'service_bill_edit', 'service_bill_view' => 'show',
                'draft_service_bill'   => 'Draft',
                'approve_service_bill' => 'Approve',
                'cancel_service_bill'  => 'Cancel',
                'customer_pay'         => 'Customer Pay',
            ]],
            'service_bill_type' => ['Service Bill Type', ['service_bill_type_access']],
            'claim' => ['Claim Generation', [
                'claim_generation_access', 'claim_edit', 'claim_view' => 'show',
                'view_claim'          => 'Claim List',
                'generate_claim'      => 'Generate Claim',
                'claim_company'       => 'Company Claim',
                'claim_pdf_generate'  => 'Generate PDF',
                'export_claim_report' => 'Export Report',
            ]],
            'services_product' => ['Service Products Menu', ['services_product_access']],
            'services_product_division' => ['Service Product Division', [
                'services_product_division' => 'view', 'services_product_division_create', 'services_product_division_edit',
                'services_product_division_delete', 'services_product_division_active', 'services_product_division_download',
            ]],
            'services_product_category' => ['Service Product Category', [
                'services_product_category' => 'view', 'services_product_category_create', 'services_product_category_edit',
                'services_product_category_delete', 'services_product_category_active', 'services_product_category_upload',
                'services_product_category_download',
            ]],
            'services_product_products' => ['Service Products', [
                'services_product_products' => 'view', 'services_product_products_create', 'services_product_products_edit',
                'services_product_products_delete', 'services_product_products_active', 'services_product_products_upload',
                'services_product_products_download',
            ]],
            'services_product_chargetype' => ['Service Charge Type', [
                'services_product_chargetype' => 'view', 'services_product_chargetype_create', 'services_product_chargetype_edit',
                'services_product_chargetype_delete', 'services_product_chargetype_active', 'services_product_chargetype_download',
            ]],
            'warranty_activation' => ['Warranty Activation', ['warranty_activation_access', 'warranty_activation_create', 'warranty_activation_download']],
            'end_user' => ['End Users', ['end_user_access', 'end_user_create', 'end_user_edit', 'end_user_download']],
        ]],

        'marketing' => ['Marketing', [
            'marketing'        => ['Marketing Menu', ['marketing_access']],
            'marketing_master' => ['Marketing Master', ['marketing_master_access', 'marketing_master_show', 'marketing_master_upload', 'marketing_master_download', 'marketing_master_template']],
            'marketing_new_dealer' => ['New Dealer (Marketing)', ['marketing_new_dealer_access', 'marketing_dealer_appointment_download' => 'download']],
            'msp_activity' => ['MSP Activity', ['msp_activity_access', 'msp_activity_upload', 'msp_activity_download', 'msp_activity_template']],
        ]],

        'loyalty' => ['Loyalty & Schemes', [
            'wallet' => ['Wallet', ['wallet_access', 'wallet_create', 'wallet_edit', 'wallet_show', 'wallet_upload', 'wallet_download', 'wallet_template']],
            'redeemed_point' => ['Redeemed Points', ['redeemedpoint_access', 'redeemedpoint_create']],
            'scheme' => ['Schemes', [
                'scheme_access', 'scheme_create', 'scheme_edit', 'scheme_show', 'scheme_delete', 'scheme_active',
                'scheme_upload', 'scheme_download', 'scheme_template',
                'scheme_access_list' => 'Scheme List',
            ]],
            'transaction_history' => ['Transaction History', ['transaction_history_access', 'transaction_history_create', 'transaction_history_delete', 'transaction_history_upload', 'transaction_history_download', 'transaction_history_template']],
            'loyalty_app_users' => ['Loyalty App Users', ['loyalty_mobile_app_users_access']],
            'damage_entry' => ['Damage Entry', ['damage_entry_access', 'damage_entry_create', 'damage_entry_download']],
            'redemption' => ['Redemption', ['redemption_access', 'redemption_create', 'redemption_edit', 'redemption_delete', 'redemption_upload', 'redemption_download', 'redemption_template']],
            'gift' => ['Gifts', ['gift_access', 'gift_create', 'gift_edit', 'gift_show', 'gift_delete', 'gift_upload', 'gift_download', 'gift_template']],
            'gift_category' => ['Gift Category', ['gift_category_access', 'gift_category_create', 'gift_category_edit', 'gift_category_delete', 'gift_category_upload', 'gift_category_download', 'gift_category_template']],
            'gift_subcategory' => ['Gift Sub Category', ['gift_subcategory_access', 'gift_subcategory_create', 'gift_subcategory_edit', 'gift_subcategory_show', 'gift_subcategory_delete', 'gift_subcategory_upload', 'gift_subcategory_download', 'gift_subcategory_template']],
            'gift_model' => ['Gift Model', ['gift_model_access', 'gift_model_create', 'gift_model_edit', 'gift_model_show', 'gift_model_delete', 'gift_model_upload', 'gift_model_download', 'gift_model_template']],
            'gift_brand' => ['Gift Brand', ['gift_brand_access', 'gift_brand_create', 'gift_brand_edit', 'gift_brand_delete', 'gift_brand_upload', 'gift_brand_download', 'gift_brand_template']],
            'customer_kyc' => ['Customer KYC', ['customer_kyc_access', 'customer_kyc_download']],
            'coupon' => ['Coupons', ['coupon_access', 'coupon_create', 'coupon_edit', 'coupon_upload', 'coupon_download', 'coupon_template']],
            'coupon_profile' => ['Coupon Profile', ['couponprofile_access']],
        ]],

        'reports' => ['Reports', [
            'reports'      => ['Reports Menu', ['reports' => 'view', 'reports_sale' => 'Sales Reports Menu']],
            'user_monthly_analysis' => ['User Monthly Analysis', ['user_monthly_analysis_report' => 'view']],
            'visit_report_r'   => ['Visit Report (Reports Menu)', ['visit_report' => 'view']],
            'user_working'     => ['User Working Report', ['user_working_report' => 'view']],
            'fos_rating'       => ['FOS Rating', ['fos_rating_report' => 'view']],
            'asm_rating'       => ['ASM Rating', ['asm_rating_report' => 'view', 'asm_rating_download', 'asm_rating_detailed_download' => 'Detailed Download']],
            'ch_rating'        => ['CH Rating', ['ch_rating_report' => 'view']],
            'product_analysis_branch' => ['Product Analysis – Branch', ['product_analysis_branch_access', 'product_analysis_branch_download']],
            'product_analysis_qty'    => ['Product Analysis – Quantity', ['product_analysis_qty_access', 'product_analysis_qty_download']],
            'product_analysis_value'  => ['Product Analysis – Value', ['product_analysis_value_access', 'product_analysis_value_download']],
            'group_wise_analysis' => ['Group Wise Analysis', ['group_wise_analysis_access', 'group_wise_analysis_download']],
            'per_employee_costing'=> ['Per Employee Costing', ['per_employee_costing_access', 'per_employee_costing_download']],
            'top_dealer'      => ['Top Dealers', ['top_dealer_access', 'top_dealer_download']],
            'dealer_growth'   => ['Dealer Growth', ['dealer_growth_access', 'dealer_growth_download']],
            'new_dealer_sale' => ['New Dealer Sale', ['new_dealer_sale_access', 'new_dealer_sale_download']],
            'sales_reports_download' => ['Sales Report Downloads', [
                'sales_branch_report_download'         => 'Branch Sales',
                'sales_dealers_branch_report_download' => 'Dealer Branch Sales',
                'cy_ly_branch_target_download'         => 'CY vs LY Branch Target',
                'cy_ly_sales_target_report_download'   => 'CY vs LY Sales Target',
                'cy_ly_sales_dealers_report_download'  => 'CY vs LY Dealer Sales',
            ]],
            'daily_visit'         => ['Daily Visit Report', ['daily_visit_report' => 'view']],
            'field_activity'      => ['Field Activity Report', ['field_activity_report' => 'view']],
            'tour_programme'      => ['Tour Programme Report', ['tour_programme_report' => 'view']],
            'monthly_movement'    => ['Monthly Movement Report', ['monthly_movement_report' => 'view']],
            'point_collections'   => ['Point Collection Report', ['point_collections_report' => 'view']],
            'territory_coverage'  => ['Territory Coverage Report', ['territory_coverage_report' => 'view']],
            'performance_parameter' => ['Performance Parameter Report', ['performance_parameter_report' => 'view']],
            'mechanics_points'    => ['Mechanic Points Report', ['mechanics_points_report' => 'view']],
            'target_vs_sales'     => ['Target vs Sales Report', ['target_vs_sales_report' => 'view']],
            'survey_analysis'     => ['Survey Analysis Report', ['survey_analysis_report' => 'view']],
            'customers_report'    => ['Customer Reports', ['customers_report_access', 'customers_report' => 'Customer Report', 'calling_report' => 'Calling Report']],
            'loyalty_report'      => ['Loyalty Reports', [
                'loyalty_report_access',
                'loyalty_summary_report'                    => 'Summary',
                'loyalty_summary_report_download'           => 'Summary Download',
                'loyalty_dealer_wise_summary_report'        => 'Dealer Wise Summary',
                'loyalty_summary_dealer_wise_report_download' => 'Dealer Wise Download',
                'loyalty_retailer_wise_summary_report'      => 'Retailer Wise Summary',
            ]],
        ]],

        'settings' => ['Settings', [
            'status'   => ['Status', ['status_access', 'status_create', 'status_edit', 'status_delete', 'status_active', 'status_upload', 'status_download', 'status_template']],
            'setting'  => ['General Settings', ['setting_access', 'setting_create', 'setting_edit']],
            'power_bi_setting'      => ['Power BI Settings', ['power_bi_setting_access']],
            'invoice_setting'       => ['Invoice Settings', ['invoice_setting_access']],
            'loyalty_app_setting'   => ['Loyalty App Settings', ['loyalty_app_setting_access']],
            'dealer_portal_setting' => ['Dealer Portal Settings', ['dealer_portal_setting_access']],
            'supports' => ['Support', ['supports_access', 'supports_create', 'supports_edit', 'supports_show', 'supports_delete', 'supports_upload', 'supports_download', 'supports_template']],
        ]],
    ],

    /*
    | Default permissions per role (matched case/punctuation-insensitively,
    | so "BM." and "bm" are the same role). Applied additively by
    | `permissions:sync --roles`; nothing already granted is removed.
    |
    | Tokens:  *                       every catalog permission
    |          @section[:cols]         a whole section (optionally only some columns)
    |          module[:cols]           a module (optionally only some columns)
    |          =permission_name        one raw permission
    |          !<token>                exclude (applied after includes)
    | Column "other" = the labelled extra actions of a module.
    */
    'role_defaults' => [
        'superadmin' => ['*'],

        'admin' => ['*', '!permission', '!role:delete'],

        'subadmin' => [
            '*', '!@settings', '!permission', '!role', '!*:delete',
        ],

        // Regional / Branch / Area managers – team oversight
        'rm'  => '@manager',
        'bm'  => '@manager',
        'asm' => '@manager',

        // Field executives
        'srbe' => '@field',
        'be'   => '@field',

        'distributor' => [
            'dashboard', 'dealer_dashboard',
            'order:view,create,show', 'sale:view,show',
            'stock:view', 'dealer_product',
            'customer_outstanding:view,download', 'dealer_account_statement',
            'payments:view,show', 'invoice:view', 'scheme:view,show',
            '=profile_password_edit',
        ],
    ],

    'role_presets' => [
        'field' => [
            'dashboard',
            'lead_management', 'lead:view', 'lead_visit', 'opportunities_status',
            'customer:view,create,edit,show', 'distributor_customer',
            // Customer types: same actions as generic customers (never delete)
            'mechanic_customer:view,create,edit,show', 'garages_customer:view,create,edit,show',
            'retailers_customer:view,create,edit,show', 'workshops_customer:view,create,edit,show',
            'market_intelligence:view,create', 'survey:view',
            'order:view,create,edit,show', 'sale:view,show',
            'tasks:view,create,edit,show', 'notes:view,create,edit,show',
            'beat:view,show', 'beat_detail', 'checkin:view', 'visit_report:view,create,edit,show',
            'hr', 'attendance:view', 'leave:view,create', 'holiday:view', 'resignation:view,create',
            'tours:view,create,edit,other', 'account', 'expense:view,create,edit',
            'complaint:view,show',
            '=profile_password_edit',
        ],
        'manager' => [
            '@preset:field',
            '@dashboard',
            'lead:view,download,upload,template,other', 'call_log',
            'customer:view,create,edit,show,download', 'distributor:view',
            'mechanic_customer:view,create,edit,show,download', 'garages_customer:view,create,edit,show,download',
            'retailers_customer:view,create,edit,show,download', 'workshops_customer:view,create,edit,show,download',
            'dealer_appointment:view,show,edit,download,other',
            'order:view,create,edit,show,download,other', 'sale:view,show,download', 'primary_sales:view,download',
            'sales_target:view,other', 'sales_target_dealers:view,download',
            'branch_wise_target:view,download', 'primary_scheme:view,other', 'forecast',
            'tasks:view,create,edit,show,download', 'beat:view,create,edit,show,download',
            'checkin:view,download', 'visit_report:view,show,download',
            'adherence_report', 'summary_report',
            'attendance:view,download,other', 'leave:view,create',
            'user:view,show,other', 'user_app_details', 'user_target', 'tours:view,create,edit,download,other', 'city_assigned', 'reportings',
            'user_location',
            'expense:view,create,edit,download,other', 'customer_outstanding:view,download',
            '@reports:view,show,download,other',
        ],
    ],
];
