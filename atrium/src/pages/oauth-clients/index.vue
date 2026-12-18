<script setup lang="ts">
import type { TableColumn } from '@refactor-circus/atrium/ui'
import GuardianErrors from '../../components/access/GuardianErrors.vue'
import type { GuardianOAuthClient } from '../../components/admin/admin'
import GuardianState from '../../components/two-factor/GuardianState.vue'
import { guardianData, useGuardianAction, useGuardianLoad } from '../../components/two-factor/guardian'

/**
 * `guardian.oauth-clients`: every OAuth client (`guardian.oauth.clients.index`,
 * not paged), with the scopes its Guardian profile allows, or an
 * "Unprofiled" badge for a client Guardian never registered, how it was
 * registered and whether it is revoked; revoking one
 * (`guardian.oauth.clients.destroy`) after a confirmation revokes its
 * tokens and every user's grant to it. Clients are created, changed and
 * adopted over the API and MCP.
 */
const { t } = useI18n()
const remove = useGuardianAction()

useHead({ title: () => t('guardian.admin.oauth_clients.title') })

const { client, data, pending, failed, status, reload } = useGuardianLoad(async guardian =>
  guardianData<{ data: GuardianOAuthClient[] }>(await guardian.GET('/oauth/clients')))

const rows = computed(() => data.value?.data ?? [])
const columns = computed<TableColumn<GuardianOAuthClient>[]>(() => [
  { id: 'name', header: t('guardian.admin.oauth_clients.fields.name') },
  { id: 'id', header: t('guardian.admin.oauth_clients.fields.id'), meta: { class: { td: 'font-mono text-xs' } } },
  { id: 'scopes', header: t('guardian.admin.oauth_clients.fields.scopes') },
  { id: 'registration', header: t('guardian.admin.oauth_clients.fields.registration'), meta: { class: { td: 'text-muted' } } },
  { id: 'status', header: t('guardian.admin.oauth_clients.fields.status') },
  { id: 'actions', meta: { class: { td: 'text-right' } } }
])

const REGISTRATIONS = ['staff', 'dynamic', 'metadata_document', 'adopted'] as const

function registrationOf(row: GuardianOAuthClient): string {
  const method = REGISTRATIONS.find(value => value === row.registration_method) ?? 'none'

  return t(`guardian.admin.oauth_clients.registration.${method}`)
}

async function revoke(row: GuardianOAuthClient): Promise<void> {
  if (!client || !window.confirm(t('guardian.admin.oauth_clients.confirm_revoke', { name: row.name }))) {
    return
  }

  if (await remove.run(async () => guardianData(await client.DELETE('/oauth/clients/{client}', { params: { path: { client: row.id } } })))) {
    await reload()
  }
}
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="t('guardian.admin.oauth_clients.title')" />
    </template>
    <template #body>
      <AtriumIntegrationScreen screen-key="guardian.oauth-clients">
        <div class="space-y-4" data-testid="guardian-oauth-clients">
          <GuardianState :ready="!pending && data !== null" :failed="failed" :status="status">
            <div class="space-y-4">
              <GuardianErrors :action="remove" testid="guardian-oauth-client-revoke" />
              <UTable :data="rows" :columns="columns" data-testid="guardian-oauth-clients-table">
                <template #name-cell="{ row }">
                  <span :data-testid="`guardian-oauth-client-${row.original.id}`">{{ row.original.name }}</span>
                  <span class="text-muted"> · {{ row.original.confidential ? t('guardian.admin.oauth_clients.confidential') : t('guardian.admin.oauth_clients.public') }}</span>
                </template>
                <template #id-cell="{ row }">{{ row.original.id }}</template>
                <template #scopes-cell="{ row }">
                  <UBadge v-if="row.original.scopes === null" color="warning" variant="subtle" :title="t('guardian.admin.oauth_clients.unprofiled_hint')" :data-testid="`guardian-oauth-client-unprofiled-${row.original.id}`">{{ t('guardian.admin.oauth_clients.unprofiled') }}</UBadge>
                  <span v-else>{{ row.original.scopes.length > 0 ? row.original.scopes.join(', ') : t('guardian.admin.oauth_clients.no_scopes') }}</span>
                </template>
                <template #registration-cell="{ row }">{{ registrationOf(row.original) }}</template>
                <template #status-cell="{ row }">
                  <UBadge v-if="row.original.revoked" color="error" variant="subtle" :data-testid="`guardian-oauth-client-revoked-${row.original.id}`">{{ t('guardian.admin.oauth_clients.revoked') }}</UBadge>
                </template>
                <template #actions-cell="{ row }">
                  <UButton v-if="!row.original.revoked" size="xs" color="error" variant="ghost" icon="i-lucide-ban" :data-testid="`guardian-oauth-client-revoke-${row.original.id}`" @click="revoke(row.original)">{{ t('guardian.admin.oauth_clients.revoke') }}</UButton>
                </template>
                <template #empty>
                  <AtriumState compact :title="t('guardian.admin.oauth_clients.empty')" data-testid="guardian-oauth-clients-empty" />
                </template>
              </UTable>
            </div>
          </GuardianState>
        </div>
      </AtriumIntegrationScreen>
    </template>
  </UDashboardPanel>
</template>
