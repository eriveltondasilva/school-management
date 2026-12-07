import { Form, Head } from "@inertiajs/react";

import Heading from "@/components/heading";
import InputError from "@/components/input-error";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Spinner } from "@/components/ui/spinner";
import { index, store } from "@/routes/admin/schools";
import { resend } from "@/routes/admin/schools/invitations";

type PendingAdminInvitation = {
    id: number;
    email: string;
    expiresAt: string | null;
    isExpired: boolean;
};

type School = {
    id: number;
    name: string;
    slug: string;
    membersCount: number;
    pendingAdminInvitations: PendingAdminInvitation[];
};

type Props = {
    schools: School[];
};

const formatDate = (iso: string | null) => (iso ? new Date(iso).toLocaleDateString("pt-BR") : "");

export default function SchoolsIndex({ schools }: Props) {
    return (
        <>
            <Head title="Escolas" />

            <div className="mx-auto w-full max-w-3xl space-y-8 p-4">
                <section>
                    <Heading
                        variant="small"
                        title="Nova escola"
                        description="A escola é criada e o primeiro administrador recebe um convite por e-mail para definir a senha."
                    />

                    <Form {...store.form()} resetOnSuccess>
                        {({ processing, errors }) => (
                            <div className="grid gap-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="name">Nome da escola</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        required
                                        data-test="school-name-input"
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="admin_email">
                                        E-mail do primeiro administrador
                                    </Label>
                                    <Input
                                        id="admin_email"
                                        name="admin_email"
                                        type="email"
                                        required
                                        data-test="school-admin-email-input"
                                    />
                                    <InputError message={errors.admin_email} />
                                </div>

                                <Button
                                    type="submit"
                                    className="w-fit"
                                    disabled={processing}
                                    data-test="create-school-button"
                                >
                                    {processing && <Spinner />}
                                    Criar escola e enviar convite
                                </Button>
                            </div>
                        )}
                    </Form>
                </section>

                <section className="space-y-3">
                    <Heading
                        variant="small"
                        title="Escolas"
                        description="Escolas cadastradas na plataforma."
                    />

                    {schools.length === 0 ? (
                        <p className="text-sm text-muted-foreground">Nenhuma escola cadastrada.</p>
                    ) : null}

                    {schools.map((school) => (
                        <div
                            key={school.id}
                            data-test="school-row"
                            className="space-y-3 rounded-lg border p-4"
                        >
                            <div className="flex items-center justify-between gap-4">
                                <div>
                                    <div className="font-medium">{school.name}</div>
                                    <div className="text-sm text-muted-foreground">
                                        {school.membersCount === 1
                                            ? "1 usuário"
                                            : `${school.membersCount} usuários`}
                                    </div>
                                </div>
                            </div>

                            {school.pendingAdminInvitations.map((invitation) => (
                                <div
                                    key={invitation.id}
                                    className="flex items-center justify-between gap-4 rounded-md bg-muted/50 p-3"
                                >
                                    <div className="space-y-1">
                                        <div className="text-sm">{invitation.email}</div>
                                        <Badge
                                            variant={
                                                invitation.isExpired ? "destructive" : "secondary"
                                            }
                                        >
                                            {invitation.isExpired
                                                ? "Convite expirado"
                                                : `Convite pendente até ${formatDate(invitation.expiresAt)}`}
                                        </Badge>
                                    </div>

                                    <Form
                                        {...resend.form({
                                            team: school.slug,
                                            invitation: invitation.id,
                                        })}
                                    >
                                        {({ processing }) => (
                                            <Button
                                                type="submit"
                                                variant="outline"
                                                size="sm"
                                                disabled={processing}
                                                data-test="resend-invitation-button"
                                            >
                                                {processing && <Spinner />}
                                                Reenviar convite
                                            </Button>
                                        )}
                                    </Form>
                                </div>
                            ))}
                        </div>
                    ))}
                </section>
            </div>
        </>
    );
}

SchoolsIndex.layout = {
    breadcrumbs: [
        {
            title: "Escolas",
            href: index(),
        },
    ],
};
