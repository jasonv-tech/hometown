/** A week of hours: day ("monday") to hour of day (6 to 19) to whether the pro works it. */
export type AvailabilityMatrix = Record<string, Record<number, boolean> | undefined>;

export interface OnboardingVehicle {
    type: string;
    year: string;
    make: string;
    model: string;
}

/** The onboarding row as OnboardingController::payload sends it; each screen's answers wait here until the last one. */
export interface OnboardingProgress {
    current_screen: number;
    founding_progress: number;
    is_completed: boolean;
    monthly_income_goal: number | null;
    /** Specialty subtype ids. */
    selected_skills: (number | string)[] | null;
    availability_matrix: AvailabilityMatrix | null;
    /** Experience level per subtype id. */
    skill_experience_levels: Record<string, string> | null;
    vehicles: OnboardingVehicle[] | null;
    tools: string[] | null;
    /** Hourly rate per subtype id. */
    skill_pricing: Record<string, number | string> | null;
    mission_statement: string | null;
}

export interface OnboardingUser {
    id: number;
    first_name: string | null;
    last_name: string | null;
    phone: string | null;
    email: string;
    contractor_status?: string;
}

/** Decimal columns arrive as text ("25.0"). */
export interface OnboardingCompany {
    id: number;
    service_area: string | null;
    service_radius_km: number | string | null;
    primary_specialty: string | null;
    zipcode: string | null;
    latitude: number | string | null;
    longitude: number | string | null;
}

/** What a screen sends: the screen it leads to and its answers. */
export type ScreenAnswers = { current_screen: number } & Record<string, unknown>;

export interface ScreenProps {
    progress: OnboardingProgress;
    onNext: (answers: ScreenAnswers) => Promise<void>;
    user: OnboardingUser | null;
    company: OnboardingCompany | null;
    googleMapsKey: string;
}
