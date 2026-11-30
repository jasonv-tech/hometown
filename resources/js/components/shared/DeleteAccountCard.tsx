import type { ReactElement } from 'react';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';

interface Props {
    /** A pro's account takes their business page and their customers' jobs with it. */
    asPro?: boolean;
}

/**
 * The way out, where people look for it. The page it opens emails a link,
 * and the link is the confirmation. It fills in the email of whoever is
 * signed in, so the address never travels in the link.
 */
export function DeleteAccountCard({ asPro = false }: Props): ReactElement {
    return (
        <Card className="border-destructive/30">
            <CardHeader>
                <CardTitle className="text-base font-semibold">Delete your account</CardTitle>
                <CardDescription>
                    {asPro
                        ? 'We email you a link to confirm. Your business page comes down, jobs still ahead are cancelled and your customers are told. It can’t be undone.'
                        : 'We email you a link to confirm. Appointments still ahead are cancelled, and each pro is told. It can’t be undone.'}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <Button
                    asChild
                    variant="outline"
                    className="border-destructive/40 text-destructive hover:bg-destructive/10 hover:text-destructive"
                >
                    <a href="/account-deletion">Delete your account</a>
                </Button>
            </CardContent>
        </Card>
    );
}
