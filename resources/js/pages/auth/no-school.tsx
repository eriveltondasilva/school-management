import { Form, Head, Link } from '@inertiajs/react';

import { Button } from '@/components/ui/button';
import { logout } from '@/routes';
import { accept, decline } from '@/routes/invitations';

type PendingInvitation = {
  code: string;
  inviterName: string;
  team: { name: string; slug: string };
};

export default function NoSchool({
  pendingInvitations,
}: {
  pendingInvitations: PendingInvitation[];
}) {
  return (
    <>
      <Head title="Sem escola" />

      {pendingInvitations.length === 0 ? (
        <p className="text-center text-sm text-muted-foreground">
          Você não tem convites pendentes. Peça ao administrador da escola que envie um novo convite
          para o seu e-mail.
        </p>
      ) : (
        <ul className="space-y-4" data-test="pending-invitations">
          {pendingInvitations.map((invitation) => (
            <li key={invitation.code} className="space-y-3 rounded-lg border p-4">
              <div>
                <p className="font-medium">{invitation.team.name}</p>
                <p className="text-sm text-muted-foreground">Convite de {invitation.inviterName}</p>
              </div>

              <div className="flex gap-2">
                <Form {...accept.form(invitation.code)}>
                  {({ processing }) => (
                    <Button type="submit" disabled={processing}>
                      Aceitar
                    </Button>
                  )}
                </Form>

                <Form {...decline.form(invitation.code)}>
                  {({ processing }) => (
                    <Button type="submit" variant="secondary" disabled={processing}>
                      Recusar
                    </Button>
                  )}
                </Form>
              </div>
            </li>
          ))}
        </ul>
      )}

      <div className="text-center">
        <Link
          href={logout()}
          as="button"
          className="text-sm text-muted-foreground underline underline-offset-4"
        >
          Sair
        </Link>
      </div>
    </>
  );
}

NoSchool.layout = {
  title: 'Você ainda não faz parte de uma escola',
  description: 'Os convites que você receber aparecem aqui.',
};
