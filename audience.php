<?php
// Who is allowed to see a notice.
// Used by the notice board, the notice details page and the notice forms.

function staffRoles() {
    return ['Academic Staff', 'Non-Academic Staff'];
}

// The audience choices a person can pick when creating a notice.
// (value saved in the database => label shown in the dropdown)
function audienceOptionsFor($role) {
    if ($role === 'Student') {
        // Students can only post notices that students are allowed to see
        return [
            'Everyone'      => 'Everyone',
            'Students Only' => 'Students only',
        ];
    }
    return [
        'Everyone'           => 'Everyone',
        'Staff Only'         => 'All staff (students cannot see)',
        'Academic Staff'     => 'Academic staff only',
        'Non-Academic Staff' => 'Non-academic staff only',
        'Students Only'      => 'Students only',
    ];
}

// Make sure the audience sent from a form is one this role is allowed to use
function cleanAudience($value, $role) {
    $options = audienceOptionsFor($role);
    return array_key_exists($value, $options) ? $value : 'Everyone';
}

// Can a user with this role see a notice with this audience?
function canSeeNotice($role, $audience) {
    if ($role === 'Admin') {
        return true; // admins see everything
    }
    switch ($audience) {
        case 'Everyone':           return true;
        case 'Staff Only':         return in_array($role, staffRoles());
        case 'Academic Staff':     return $role === 'Academic Staff';
        case 'Non-Academic Staff': return $role === 'Non-Academic Staff';
        case 'Students Only':      return $role === 'Student';
    }
    return false;
}
?>
