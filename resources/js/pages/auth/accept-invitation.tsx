import { Form, Head } from "@inertiajs/react";

import InputError from "@/components/input-error";
import PasswordInput from "@/components/password-input";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Spinner } from "@/components/ui/spinner";
import { store } from "@/routes/invitations/join";

type Props = {
    invitation: {
        code: string;
        email: string;
        teamName: string;
        roleLabel: string;
    };
    passwordRules: string;
};

export default function AcceptInvitation({ invitation, passwordRules }: Props) {
    return (
        <>
            <Head title="Criar acesso" />

            <p className="mb-6 text-center text-sm text-muted-foreground">
                Você foi convidado(a) para <strong>{invitation.teamName}</strong> como{" "}
                {invitation.roleLabel}.
            </p>

            <Form
                {...store.form(invitation.code)}
                resetOnSuccess={["password", "password_confirmation"]}
            >
                {({ processing, errors }) => (
                    <div className="grid gap-6">
                        <div className="grid gap-2">
                            <Label htmlFor="email">E-mail</Label>
                            <Input
                                id="email"
                                type="email"
                                value={invitation.email}
                                className="mt-1 block w-full"
                                readOnly
                            />
                            <InputError message={errors.email} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="name">Nome</Label>
                            <Input
                                id="name"
                                name="name"
                                autoComplete="name"
                                className="mt-1 block w-full"
                                autoFocus
                                required
                            />
                            <InputError message={errors.name} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password">Senha</Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                autoComplete="new-password"
                                className="mt-1 block w-full"
                                required
                                passwordrules={passwordRules}
                            />
                            <InputError message={errors.password} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password_confirmation">Confirmar senha</Label>
                            <PasswordInput
                                id="password_confirmation"
                                name="password_confirmation"
                                autoComplete="new-password"
                                className="mt-1 block w-full"
                                required
                                passwordrules={passwordRules}
                            />
                            <InputError message={errors.password_confirmation} />
                        </div>

                        <Button
                            type="submit"
                            className="mt-4 w-full"
                            disabled={processing}
                            data-test="accept-invitation-button"
                        >
                            {processing && <Spinner />}
                            Criar acesso e entrar
                        </Button>
                    </div>
                )}
            </Form>
        </>
    );
}

AcceptInvitation.layout = {
    title: "Criar acesso",
    description: "Defina seu nome e sua senha para entrar no sistema",
};
