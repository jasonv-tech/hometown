import type { ReactElement, RefObject } from 'react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { postForm } from '@/lib/json';
import { FormPanel } from '@/web/components/shared/FormPanel';
import { EMPTY_TASK_FORM, type TaskFormData } from './taskData';

type Update = <K extends keyof TaskFormData>(field: K, value: TaskFormData[K]) => void;

/** Saves the task; null when it went in, else what to tell the pro. Throws when the server can't be reached. */
function saveTask(form: TaskFormData): Promise<string | null> {
    return postForm(
        '/portal/contractor/api/tasks',
        {
            title: form.title,
            description: form.description || null,
            due_at: form.due_date || null,
            priority: form.priority,
            channel_hint: form.channel_hint,
        },
        'We couldn’t save the task. Try again.',
    );
}

/** How urgent, and how to reach the customer about it. */
function TaskSelects({ form, update }: { form: TaskFormData; update: Update }): ReactElement {
    return (
        <>
            <div className="space-y-1.5">
                <Label htmlFor="t-priority">Priority</Label>
                <Select
                    value={form.priority}
                    onValueChange={(v) => {
                        update('priority', v as TaskFormData['priority']);
                    }}
                >
                    <SelectTrigger id="t-priority" className="w-full">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="low">Low</SelectItem>
                        <SelectItem value="normal">Normal</SelectItem>
                        <SelectItem value="high">High</SelectItem>
                        <SelectItem value="urgent">Urgent</SelectItem>
                    </SelectContent>
                </Select>
            </div>
            <div className="space-y-1.5">
                <Label htmlFor="t-channel">Contact method</Label>
                <Select
                    value={form.channel_hint}
                    onValueChange={(v) => {
                        update('channel_hint', v as TaskFormData['channel_hint']);
                    }}
                >
                    <SelectTrigger id="t-channel" className="w-full">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="none">None</SelectItem>
                        <SelectItem value="call">Phone call</SelectItem>
                        <SelectItem value="sms">Text message</SelectItem>
                        <SelectItem value="email">Email</SelectItem>
                        <SelectItem value="visit">Site visit</SelectItem>
                    </SelectContent>
                </Select>
            </div>
        </>
    );
}

function Fields({
    form,
    update,
    titleRef,
}: {
    form: TaskFormData;
    update: Update;
    titleRef: RefObject<HTMLInputElement>;
}): ReactElement {
    return (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div className="space-y-1.5 sm:col-span-2">
                <Label htmlFor="t-title">Task title</Label>
                <Input
                    id="t-title"
                    placeholder="Follow up with customer, inspect job site…"
                    value={form.title}
                    onChange={(e) => {
                        update('title', e.target.value);
                    }}
                    ref={titleRef}
                />
            </div>
            <div className="space-y-1.5 sm:col-span-2">
                <Label htmlFor="t-desc">Description (optional)</Label>
                <Textarea
                    id="t-desc"
                    rows={2}
                    placeholder="Add any notes or details…"
                    value={form.description}
                    onChange={(e) => {
                        update('description', e.target.value);
                    }}
                />
            </div>
            <div className="space-y-1.5">
                <Label htmlFor="t-due">Due date</Label>
                <Input
                    id="t-due"
                    type="datetime-local"
                    value={form.due_date}
                    onChange={(e) => {
                        update('due_date', e.target.value);
                    }}
                />
            </div>
            <TaskSelects form={form} update={update} />
        </div>
    );
}

/** A task added by hand; the page reloads with it in its lane. Escape closes the form, as the X does. */
export function TaskForm({ onClose }: { onClose: () => void }): ReactElement {
    const [taskForm, setTaskForm] = useState<TaskFormData>(EMPTY_TASK_FORM);
    const [saving, setSaving] = useState(false);
    const titleRef = useRef<HTMLInputElement>(null);
    useEffect(() => {
        titleRef.current?.focus();
    }, []);
    const update = useCallback<Update>((field, value) => {
        setTaskForm((prev) => ({ ...prev, [field]: value }));
    }, []);
    const create = async (): Promise<void> => {
        if (!taskForm.title.trim()) {
            toast.error('Give your task a title');
            return;
        }
        setSaving(true);
        try {
            const failed = await saveTask(taskForm);
            if (failed) {
                toast.error(failed);
                return;
            }
            toast.success('Task created');
            onClose();
            window.location.reload();
        } catch {
            toast.error('We couldn’t reach the server. Check your connection and try again.');
        } finally {
            setSaving(false);
        }
    };
    return (
        <FormPanel
            title="Create a new task"
            onClose={onClose}
            onSubmit={() => void create()}
            saving={saving}
            submitLabel="Create task"
        >
            <Fields form={taskForm} update={update} titleRef={titleRef} />
        </FormPanel>
    );
}
