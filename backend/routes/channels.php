<?php

use App\Models\MyClass;
use App\Models\StudentRecord;
use Illuminate\Support\Facades\Broadcast;

$guards = ['guards' => ['api', 'web']];

Broadcast::channel('App.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
}, $guards);

Broadcast::channel('user.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
}, $guards);

Broadcast::channel('school.{schoolId}', function ($user, $schoolId) {
    $sid = (int) $schoolId;
    if (in_array($user->user_type, ['software_owner', 'super_admin'], true) && empty($user->school_id)) {
        return true;
    }

    return (int) $user->school_id === $sid;
}, $guards);

Broadcast::channel('class.{classId}', function ($user, $classId) {
    $cls = MyClass::withoutGlobalScopes()->find((int) $classId, ['id', 'school_id']);
    if (!$cls || ((int) $user->school_id !== (int) $cls->school_id && !in_array($user->user_type, ['software_owner', 'super_admin'], true))) {
        return false;
    }

    if ($user->user_type === 'student') {
        return StudentRecord::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->where('my_class_id', $cls->id)
            ->exists();
    }

    if ($user->user_type === 'parent') {
        return StudentRecord::withoutGlobalScopes()
            ->where('my_parent_id', $user->id)
            ->where('my_class_id', $cls->id)
            ->exists();
    }

    return true;
}, $guards);

Broadcast::channel('student.{studentRecordId}', function ($user, $studentRecordId) {
    $sr = StudentRecord::withoutGlobalScopes()->find((int) $studentRecordId, ['id', 'school_id', 'user_id', 'my_parent_id']);
    if (!$sr) {
        return false;
    }

    if ($user->user_type === 'student') {
        return (int) $sr->user_id === (int) $user->id;
    }

    if ($user->user_type === 'parent') {
        return (int) $sr->my_parent_id === (int) $user->id;
    }

    if (in_array($user->user_type, ['software_owner', 'super_admin'], true) && empty($user->school_id)) {
        return true;
    }

    return (int) $user->school_id === (int) $sr->school_id;
}, $guards);
