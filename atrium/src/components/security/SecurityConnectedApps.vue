<script setup lang="ts">
import GuardianActionError from '../two-factor/GuardianActionError.vue'
import GuardianState from '../two-factor/GuardianState.vue'
import { formatDate, guardianData, useGuardianAction, useGuardianLoad } from '../two-factor/guardian'
import type { GuardianGrant } from './security'

/**
 * The connected apps section of `/guardian/security`: the OAuth clients the
 * user approved (`guardian.oauth.grants.index`), with what each may do and
 * when it was last approved; disconnecting one
 * (`guardian.oauth.grants.destroy`) after a confirmation revokes the grant
 * and every token the app holds for the user.
 */
const { t } = useI18n()
const revoking = useGuardianAction()

const { client, data: grants, pending, failed, status, reload } = useGuardianLoad(async guardian =>
  guardianData<{ data: GuardianGrant[] }>(await guardian.GET('/oauth/grants')).data)

function nameOf(grant: GuardianGrant): string {
  return typeof grant.client_name === 'string' && grant.client_name !== '' ? grant.client_name : t('guardian.security.connected_apps.unnamed')
}

async function disconnect(grant: GuardianGrant): Promise<void> {
  if (!client || !window.confirm(t('guardian.security.connected_apps.confirm_disconnect', { name: nameOf(grant) }))) {
    return
  }

  if (await revoking.run(async () => guardianData(await client.DELETE('/oauth/grants/{grant}', { params: { path: { grant: grant.id } } })))) {
    await reload()
  }
}
</script>

<template>
  <UCard data-testid="guardian-security-connected-apps">
    <template #header>
      <h2 class="font-semibold">{{ t('guardian.security.connected_apps.title') }}</h2>
    </template>
    <GuardianState :ready="!pending && grants !== null" :failed="failed" :status="status" compact>
      <div class="space-y-4">
        <GuardianActionError :action="revoking" />
        <ul class="divide-y divide-default text-sm">
          <li v-for="grant in grants ?? []" :key="grant.id" class="flex flex-wrap items-center justify-between gap-2 py-2" :data-testid="`guardian-connected-app-${grant.id}`">
            <span>
              <strong>{{ nameOf(grant) }}</strong>
              <span class="text-muted"> · {{ grant.scopes.length > 0 ? t('guardian.security.connected_apps.scopes', { scopes: grant.scopes.join(', ') }) : t('guardian.security.connected_apps.no_scopes') }} · {{ t('guardian.security.connected_apps.approved', { date: formatDate(grant.last_approved_at) }) }}</span>
            </span>
            <UButton size="xs" color="error" variant="ghost" icon="i-lucide-unplug" :data-testid="`guardian-connected-app-revoke-${grant.id}`" @click="disconnect(grant)">
              {{ t('guardian.security.connected_apps.disconnect') }}
            </UButton>
          </li>
          <li v-if="(grants ?? []).length === 0" class="py-2 text-muted" data-testid="guardian-connected-apps-none">{{ t('guardian.security.connected_apps.none') }}</li>
        </ul>
      </div>
    </GuardianState>
  </UCard>
</template>
