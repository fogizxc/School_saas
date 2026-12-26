<?php

namespace App\Services;

class AcademicCollaborationService
{
    /**
     * Ensure baseline demo assignments exist in DB (no-op in clean production/staging)
     */
    public static function ensureBaselineAssignments()
    {
        // Clean data driven - no mock auto-insertion
    }

    /**
     * Ensure baseline parent-teacher messages exist (no-op in clean production/staging)
     */
    public static function ensureBaselineMessages()
    {
        // Clean data driven - no mock auto-insertion
    }

    /**
     * Ensure baseline attendance excuses exist (no-op in clean production/staging)
     */
    public static function ensureBaselineExcuses()
    {
        // Clean data driven - no mock auto-insertion
    }

    /**
     * Ensure baseline homeroom thoughts exist (no-op in clean production/staging)
     */
    public static function ensureBaselineThoughts()
    {
        // Clean data driven - no mock auto-insertion
    }
}
