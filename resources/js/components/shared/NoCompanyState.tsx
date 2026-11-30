import type { ReactElement } from 'react';
import { Building2 } from 'lucide-react';
import { Card, CardContent } from '@/components/ui/card';
import { Button } from '@/components/ui/button';

interface NoCompanyStateProps {
    title?: string;
    description?: string;
}

/**
 * Rendered on every v2 contractor page when the signed-in user has no Company record yet: an empty state with a CTA to
 * complete the company profile, not a silent redirect that makes buttons feel broken.
 */
export function NoCompanyState({
    title = 'Set up your company first',
    description = 'Complete your company profile to unlock analytics, invoicing, earnings, reviews and more.',
}: NoCompanyStateProps): ReactElement {
    return (
        <Card>
            <CardContent className="flex flex-col items-center gap-4 px-6 py-4 text-center">
                <div className="flex h-14 w-14 items-center justify-center rounded-2xl bg-muted text-foreground">
                    <Building2 className="h-6 w-6" />
                </div>
                <div className="max-w-sm">
                    <h3 className="text-lg font-semibold text-foreground">{title}</h3>
                    <p className="mt-1 text-sm text-muted-foreground">{description}</p>
                </div>
                <Button asChild>
                    <a href="/portal/account">Go to account</a>
                </Button>
            </CardContent>
        </Card>
    );
}
