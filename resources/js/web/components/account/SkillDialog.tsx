import { type ReactElement } from 'react';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { AccountItemDialog } from '@/web/components/account/AccountItemDialog';
import type { Skill } from '@/web/components/account/types';

const EXPERIENCE_OPTIONS: NonNullable<Skill['experience_level']>[] = ['starter', 'solid', 'pro', 'expert'];

type Level = NonNullable<Skill['experience_level']>;

interface SkillFormState {
    id: number | undefined;
    name: string;
    category: string;
    experience_level: Level;
    hourly_rate: number;
}

function formFor(editing: Skill | null): SkillFormState {
    return {
        id: editing?.id,
        name: editing?.name ?? '',
        category: editing?.category ?? 'General',
        experience_level: editing?.experience_level ?? 'starter',
        hourly_rate: editing?.hourly_rate ?? 50,
    };
}

function LevelAndRate({
    form,
    setForm,
}: {
    form: SkillFormState;
    setForm: (form: SkillFormState) => void;
}): ReactElement {
    return (
        <div className="grid grid-cols-2 gap-3">
            <div className="space-y-1.5">
                <Label htmlFor="skill-level">Experience</Label>
                <Select
                    value={form.experience_level}
                    onValueChange={(v) => {
                        setForm({ ...form, experience_level: v as Level });
                    }}
                >
                    <SelectTrigger id="skill-level">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {EXPERIENCE_OPTIONS.map((o) => (
                            <SelectItem key={o} value={o}>
                                {o}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>
            <div className="space-y-1.5">
                <Label htmlFor="skill-rate">Hourly rate (USD)</Label>
                <Input
                    id="skill-rate"
                    type="number"
                    min={0}
                    max={999}
                    required
                    value={form.hourly_rate}
                    onChange={(e) => {
                        setForm({ ...form, hourly_rate: Number(e.target.value) });
                    }}
                />
            </div>
        </div>
    );
}

function SkillFields({
    form,
    setForm,
}: {
    form: SkillFormState;
    setForm: (form: SkillFormState) => void;
}): ReactElement {
    return (
        <>
            <div className="space-y-1.5">
                <Label htmlFor="skill-name">Name</Label>
                <Input
                    id="skill-name"
                    required
                    value={form.name}
                    onChange={(e) => {
                        setForm({ ...form, name: e.target.value });
                    }}
                    placeholder="e.g. Lawn mowing"
                />
            </div>
            <div className="space-y-1.5">
                <Label htmlFor="skill-cat">Category (optional)</Label>
                <Input
                    id="skill-cat"
                    value={form.category}
                    onChange={(e) => {
                        setForm({ ...form, category: e.target.value });
                    }}
                />
            </div>
            <LevelAndRate form={form} setForm={setForm} />
        </>
    );
}

export function SkillDialog({
    open,
    onOpenChange,
    editing,
    onSaved,
}: {
    open: boolean;
    onOpenChange: (o: boolean) => void;
    editing: Skill | null;
    onSaved: (items: Skill[]) => void;
}): ReactElement {
    return (
        <AccountItemDialog
            open={open}
            onOpenChange={onOpenChange}
            title={editing ? 'Edit skill' : 'Add skill'}
            description="Describe a service you offer."
            editing={editing}
            startFrom={formFor}
            url="/portal/account/skills"
            listKey="skills"
            failMessage="We couldn’t save the skill. Try again."
            onSaved={onSaved}
            fields={(form, setForm) => <SkillFields form={form} setForm={setForm} />}
        />
    );
}
