<?php

/** Automatic strikes (StrikeService): comment notice, ban reasons, types and emails */
return [
    'notice' => ':severity: you have :count of :limit.',

    'severity' => [
        'light'  => 'Light strike',
        'medium' => 'Medium strike',
        'severe' => 'Severe strike',
    ],

    'types' => [
        'comment_profanity'   => 'Words that are not allowed in a comment',
        'rate_limit'          => 'Too many requests',
        'report_minor'        => 'Reported content that was confirmed',
        'discarded_entry'     => 'Entry discarded by moderation',
        'api_abuse'           => 'External API abuse',
        'spam'                => 'Spam',
        'copyright'           => "Someone else's content",
        'vandalism'           => 'Vandalism: a deletion that had to be restored',
        'unauthorized_access' => 'Attempts to access without permission',
        'offensive_content'   => 'Offensive content',
    ],

    'reason' => [
        'light'  => 'Automatic ban: :count active light strikes. Lasts :days days.',
        'medium' => 'Automatic permanent ban: :count active medium strikes.',
        'severe' => 'Automatic permanent ban: :count active severe strikes.',
    ],

    'banned_email'  => 'This email is suspended. Write to :contact if you think this is a mistake.',
    'banned_api'    => 'Your account is suspended.',

    'mail' => [
        'greeting'      => 'Hello, :name',
        'strike_subject' => ':severity on your account',
        'strike_line'   => 'A strike has been recorded on your account: :type.',
        'strike_count'  => 'Severity: :severity. You have :count of :limit; when you reach the limit your account will be permanently suspended.',
        'strike_expires' => 'This strike expires on :date.',
        'strike_claim'  => 'You can see your strikes in your account. If you think this is a mistake, write to :email and a person will review it.',

        'ban_subject'   => 'Your account has been suspended',
        'ban_temporary' => 'For accumulating too many strikes, your account is suspended until :date.',
        'ban_permanent' => 'For accumulating too many strikes, your account has been permanently suspended.',
        'ban_automatic' => 'The suspension is automatic. If you think this is a mistake, write to :email and a person will review it.',
    ],
];
