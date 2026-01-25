<?php
/**
 * Welcome Controller
 * Handles landing page data and configuration
 */

class WelcomeController {
    /**
     * Get system features for display
     */
    public function getFeatures(): array {
        return [
            [
                'icon' => 'student',
                'title' => 'Student Management'
            ],
            [
                'icon' => 'enrollment',
                'title' => 'Course Enrollment'
            ],
            [
                'icon' => 'course',
                'title' => 'Course Management'
            ],
            [
                'icon' => 'program',
                'title' => 'Program Tracking'
            ],
            [
                'icon' => 'instructor',
                'title' => 'Faculty Portal'
            ],
            [
                'icon' => 'report',
                'title' => 'Reports & Analytics'
            ]
        ];
    }

    /**
     * Get page title
     */
    public function getPageTitle(): string {
        return 'Welcome - ' . config()['app']['title'];
    }

    /**
     * Get app title
     */
    public function getAppTitle(): string {
        return config()['app']['title'];
    }

    /**
     * Get developer credit
     */
    public function getDeveloperCredit(): string {
        return 'Hannah Lorainne Genandoy';
    }
}
