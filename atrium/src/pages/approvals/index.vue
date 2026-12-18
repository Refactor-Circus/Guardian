<script setup lang="ts">
import type { SelectItem, TableColumn } from '@refactor-circus/atrium/ui'
import GuardianPager from '../../components/access/GuardianPager.vue'
import { pageOf } from '../../components/access/access'
import { ADMIN_PAGE_SIZE, APPROVAL_STATUSES, type GuardianApproval, type GuardianApprovalStatus } from '../../components/admin/admin'
import GuardianState from '../../components/two-factor/GuardianState.vue'
import { formatDate, guardianData, useGuardianLoad, type GuardianPage } from '../../components/two-factor/guardian'

/**
 * `guardian.approvals`: every holder's action approvals
 * (`guardian.approvals.index`, needs `guardian.approvals.view`), newest
 * first, a page at a time, filtered by status. Each row shows what was
 * approved (title and summary), how, by whom and how it ended; the
 * destination only masked. Read-only: holders answer their own approvals
 * where the action was asked for.
 */
const { t } = useI18n()

useHead({ title: () => t('guardian.admin.approvals.title') })

const page = ref(1)
const status = ref<GuardianApprovalStatus | ''>('')
const query = computed(() => ({
  per_page: ADMIN_PAGE_SIZE,
  ...(status.value !== '' ? { status: status.value } : {}),
  ...(page.value > 1 ? { page: page.value } : {})
}))

const { data, pending, failed, status: loadStatus } = useGuardianLoad(async guardian =>
  guardianData<GuardianPage<GuardianApproval>>(await guardian.GET('/approvals', { params: { query: query.value } })), query)

const rows = computed(() => data.value?.data ?? [])
const paging = computed(() => pageOf(data.value))
const statuses = computed<SelectItem[]>(() => APPROVAL_STATUSES.map(value => ({ label: t(`guardian.admin.approvals.statuses.${value}`), value })))
const columns = computed<TableColumn<GuardianApproval>[]>(() => [
  { id: 'title', header: t('guardian.admin.approvals.fields.title') },
  { id: 'holder', header: t('guardian.admin.approvals.fields.holder') },
  { id: 'method', header: t('guardian.admin.approvals.fields.method') },
  { id: 'status', header: t('guardian.admin.approvals.fields.status') },
  { id: 'created_at', header: t('guardian.admin.approvals.fields.created_at'), meta: { class: { td: 'text-muted' } } }
])

function summaryOf(approval: GuardianApproval): string {
  return Object.entries(approval.summary as Record<string, string>).map(([label, value]) => `${label}: ${value}`).join(' · ')
}

function colourOf(value: string): 'success' | 'error' | 'warning' | 'neutral' {
  if (value === 'consumed' || value === 'approved') {
    return 'success'
  }

  if (value === 'denied' || value === 'bypassed') {
    return 'error'
  }

  return value === 'pending' ? 'warning' : 'neutral'
}

watch(status, () => {
  page.value = 1
})

function go(next: number): void {
  page.value = next
}
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="t('guardian.admin.approvals.title')" />
    </template>
    <template #body>
      <AtriumIntegrationScreen screen-key="guardian.approvals">
        <div class="space-y-4" data-testid="guardian-approvals">
          <UFormField :label="t('guardian.admin.approvals.fields.status')">
            <AtriumSelect v-model="status" :items="statuses" :blank="t('guardian.admin.approvals.any_status')" class="w-48" data-testid="guardian-approvals-status" />
          </UFormField>

          <GuardianState :ready="!pending && data !== null" :failed="failed" :status="loadStatus">
            <div class="space-y-4">
              <UTable :data="rows" :columns="columns" data-testid="guardian-approvals-table">
                <template #title-cell="{ row }">
                  <div :data-testid="`guardian-approval-${row.original.id}`">
                    <p class="font-medium">{{ row.original.title }}</p>
                    <p class="text-xs text-muted">{{ row.original.action }} — {{ summaryOf(row.original) }}</p>
                  </div>
                </template>
                <template #holder-cell="{ row }">
                  <span>{{ row.original.holder_id }}</span>
                  <span v-if="row.original.actor_id" class="text-xs text-muted"> ({{ t('guardian.admin.approvals.asked_by', { actor: row.original.actor_id }) }})</span>
                </template>
                <template #method-cell="{ row }">
                  {{ row.original.method ?? '—' }}<span v-if="row.original.destination" class="text-xs text-muted"> {{ row.original.destination }}</span>
                </template>
                <template #status-cell="{ row }">
                  <UBadge :color="colourOf(row.original.status)" variant="subtle" :data-testid="`guardian-approval-status-${row.original.id}`">{{ t(`guardian.admin.approvals.statuses.${row.original.status}`) }}</UBadge>
                </template>
                <template #created_at-cell="{ row }">{{ formatDate(row.original.created_at) }}</template>
                <template #empty>
                  <AtriumState compact :title="t('guardian.admin.approvals.empty')" data-testid="guardian-approvals-empty" />
                </template>
              </UTable>

              <GuardianPager :current="paging.current" :last="paging.last" testid="guardian-approvals" @go="go" />
            </div>
          </GuardianState>
        </div>
      </AtriumIntegrationScreen>
    </template>
  </UDashboardPanel>
</template>
