import { useState, type ReactElement } from 'react';
import { Plus } from 'lucide-react';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';

import type { Skill } from '@/web/components/account/types';
import { ListRow } from '@/web/components/account/ListRow';
import { delRequest } from '@/web/components/account/requests';
import { SkillDialog } from '@/web/components/account/SkillDialog';

export function SkillsPanel({ skills, onChange }: { skills: Skill[]; onChange: (s: Skill[]) => void }): ReactElement {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<Skill | null>(null);

    const remove = async (id: number) => {
        try {
            const data = await delRequest<{ skills?: Skill[] }>(`/portal/account/skills/${String(id)}`);
            if (data.skills) onChange(data.skills);
        } catch {
            // The row stays; removing it again tries again.
        }
    };

    return (
        <Card>
            <CardHeader className="flex flex-row items-center justify-between space-y-0">
                <div>
                    <CardTitle className="text-base font-semibold">Skills</CardTitle>
                    <CardDescription>What you specialize in.</CardDescription>
                </div>
                <Button
                    size="sm"
                    onClick={() => {
                        setEditing(null);
                        setOpen(true);
                    }}
                >
                    <Plus className="h-4 w-4" />
                    Add skill
                </Button>
            </CardHeader>
            <CardContent>
                {skills.length === 0 ? (
                    <p className="text-sm text-muted-foreground">You haven't added any skills yet.</p>
                ) : (
                    <ul className="divide-y divide-border">
                        {skills.map((s) => (
                            <ListRow
                                key={s.id}
                                title={s.name}
                                detail={`${s.experience_level ?? 'starter'}${typeof s.hourly_rate === 'number' ? ` · $${String(s.hourly_rate)}/hr` : ''}`}
                                onEdit={() => {
                                    setEditing(s);
                                    setOpen(true);
                                }}
                                onRemove={() => void remove(s.id)}
                            />
                        ))}
                    </ul>
                )}
            </CardContent>

            <SkillDialog
                open={open}
                onOpenChange={setOpen}
                editing={editing}
                onSaved={(list) => {
                    onChange(list);
                    setOpen(false);
                }}
            />
        </Card>
    );
}
