<?php

namespace App\Http\Middleware;

use App\Models\School;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Middleware to apply school-specific theme colors and branding.
 * Injects CSS custom properties into Inertia shared data for dynamic theming.
 */
class ApplySchoolTheme
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     */
    public function handle(Request $request, Closure $next): mixed
    {
        $user = $request->user();
        
        if ($user && $user->school_id) {
            $school = School::withTrashed()->find($user->school_id);
            
            if ($school) {
                // Share theme data with all Inertia responses
                Inertia::share('theme', [
                    'primary_color' => $school->primary_color ?? '#6366F1',
                    'secondary_color' => $school->secondary_color ?? '#3f37c9',
                    'logo_path' => $school->logo ? asset('storage/' . $school->logo) : null,
                    'school_name' => $school->name,
                ]);
                
                // Store current school in request for controllers
                $request->merge(['current_school' => $school]);
            }
        }
        
        return $next($request);
    }
}
