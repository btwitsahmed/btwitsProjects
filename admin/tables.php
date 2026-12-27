<?php
/**
 * What admins can manage. manage.php builds its forms and its queries from this list, so only the tables and
 * columns written here can ever be reached.
 *
 * Kinds: text, long (a text box), email, date, time, number, gender.
 * password and passport are saved as a one-way hash and never shown.
 */
return [
    'agency' => ['title' => 'Agencies', 'one' => 'agency', 'table' => 'travel_agency', 'id' => 'agency_id', 'fields' => [
        'agency_name' => ['Name', 'text'],
        'address' => ['Address', 'text'],
        'phone_number' => ['Phone number', 'text'],
        'email' => ['Email', 'email'],
        'referal_links' => ['Referral links', 'text'],
        'agency_description' => ['Description', 'long'],
        'feedback' => ['Feedback', 'long'],
    ]],
    'account' => ['title' => 'Accounts', 'one' => 'account', 'table' => 'account', 'id' => 'account_id', 'fields' => [
        'username' => ['Username', 'text'],
        'password' => ['Password', 'password'],
        'user_id' => ['User ID', 'number'],
    ]],
    'appointment' => ['title' => 'Appointments', 'one' => 'appointment', 'table' => 'appointment', 'id' => 'appointment_id', 'fields' => [
        'day' => ['Day', 'date'],
        'time' => ['Time', 'time'],
        'status' => ['Status', 'text'],
        'office_id' => ['Office ID', 'number'],
    ]],
    'appointment_service' => ['title' => 'Appointment Services', 'one' => 'appointment service', 'table' => 'appointment_service', 'id' => 'appointmentservice_id', 'fields' => [
        'service_fee' => ['Service fee', 'number'],
        'cancellation_policy' => ['Cancellation policy', 'text'],
        'appointment_id' => ['Appointment ID', 'number'],
    ]],
    'country' => ['title' => 'Countries', 'one' => 'country', 'table' => 'country', 'id' => 'country_id', 'fields' => [
        'country_name' => ['Name', 'text'],
        'region' => ['Region', 'text'],
        'language' => ['Language', 'text'],
        'currency' => ['Currency', 'text'],
    ]],
    'feedback' => ['title' => 'Feedback', 'one' => 'feedback', 'table' => 'feedback', 'id' => 'feedback_id', 'fields' => [
        'email' => ['Email', 'email'],
        'name' => ['Name', 'text'],
        'comment' => ['Comment', 'long'],
        'date' => ['Date', 'date'],
    ]],
    'issuing_office' => ['title' => 'Issuing Offices', 'one' => 'issuing office', 'table' => 'issuing_office', 'id' => 'office_id', 'fields' => [
        'office_name' => ['Name', 'text'],
        'office_location' => ['Location', 'text'],
        'opening_time' => ['Opening time', 'time'],
        'closeing_time' => ['Closing time', 'time'], // spelled this way in the database
        'country_id' => ['Country ID', 'number'],
    ]],
    'user' => ['title' => 'Users', 'one' => 'user', 'table' => 'user', 'id' => 'user_id', 'fields' => [
        'name' => ['Name', 'text'],
        'user_address' => ['Address', 'text'],
        'user_gender' => ['Gender', 'gender'],
        'user_phone' => ['Phone', 'text'],
        'user_mail' => ['Email', 'email'],
        'user_dob' => ['Date of birth', 'date'],
        'passport' => ['Passport', 'passport'],
        'subscription' => ['Subscription', 'text'],
    ]],
    'visa' => ['title' => 'Visas', 'one' => 'visa', 'table' => 'visa', 'id' => 'visa_id', 'fields' => [
        'issuing_country' => ['Issuing country', 'text'],
        'visa_fee' => ['Visa fee', 'number'],
        'expiration_date' => ['Expiration date', 'date'],
        'country_id' => ['Country ID', 'number'],
    ]],
    'visa_type' => ['title' => 'Visa Types', 'one' => 'visa type', 'table' => 'visa_types', 'id' => 'visatype_id', 'fields' => [
        'visatype_name' => ['Name', 'text'],
    ]],
    // Only Paymob's signed messages may change a payment, so admins can look but not edit. Refund in Paymob's dashboard.
    'payment' => ['title' => 'Payments', 'one' => 'payment', 'table' => 'payment', 'id' => 'payment_id', 'read_only' => true, 'fields' => [
        'account_id' => ['Account ID', 'number'],
        'amount_cents' => ['Amount in cents', 'number'],
        'currency' => ['Currency', 'text'],
        'status' => ['Status', 'text'],
        'paymob_order_id' => ['Paymob order', 'text'],
        'transaction_id' => ['Paymob transaction', 'text'],
        'created_at' => ['Started', 'text'],
        'paid_at' => ['Paid', 'text'],
    ]],
];
