<template>
  <div class="max-w-7xl mx-auto px-4 py-6">
    <div class="flex justify-between items-center mb-6">
      <h2 class="text-2xl font-bold">Mes Factures</h2>
          <button
        @click="showModal = true"
        class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium"
          >
        Nouvelle Facture
          </button>
      </div>

    <div v-if="loading" class="text-center py-8">
      <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
      <p class="mt-2 text-gray-600">Chargement...</p>
      </div>
    <div v-else-if="invoices.length === 0" class="text-center py-8">
      <p class="text-gray-600">Aucune facture trouvée</p>
    </div>
    <div v-else class="bg-white rounded-lg shadow overflow-hidden">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Client</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Devise</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Statut</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Émise le</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Échéance</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <template v-for="invoice in invoices" :key="invoice.id">
            <tr class="hover:bg-gray-50">
              <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                #{{ invoice.id }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                {{ invoice.attributes.customer_name }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                {{ invoice.attributes.currency }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <span :class="getStatusClass(invoice.attributes.status)" class="px-2 py-1 rounded-full text-xs font-medium">
                  {{ getStatusLabel(invoice.attributes.status) }}
                </span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                {{ formatDate(invoice.attributes.issued_at) }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                {{ formatDate(invoice.attributes.due_at) }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                {{ formatCurrency(invoice.attributes.total_due, invoice.attributes.currency) }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                <div class="flex space-x-2">
                  <button
                    @click="toggleItems(invoice.id)"
                    class="text-purple-600 hover:text-purple-900 text-xs bg-purple-100 hover:bg-purple-200 px-2 py-1 rounded"
                  >
                    {{ expandedItems[invoice.id] ? 'Masquer Articles' : 'Voir Articles' }}
                  </button>
                  <button
                    v-if="invoice.attributes.status === 'draft'"
                    @click="updateStatus(invoice.id, 'sent')"
                    :disabled="updatingStatus[invoice.id]"
                    class="text-blue-600 hover:text-blue-900 text-xs bg-blue-100 hover:bg-blue-200 px-2 py-1 rounded disabled:opacity-50 disabled:cursor-not-allowed flex items-center"
                  >
                    <svg v-if="updatingStatus[invoice.id]" class="animate-spin -ml-1 mr-1 h-3 w-3 text-blue-600" fill="none" viewBox="0 0 24 24">
                      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    {{ updatingStatus[invoice.id] ? 'Mise à jour...' : 'Marquer Envoyée' }}
                  </button>
                  <button
                    v-if="invoice.attributes.status === 'sent'"
                    @click="updateStatus(invoice.id, 'paid')"
                    :disabled="updatingStatus[invoice.id]"
                    class="text-green-600 hover:text-green-900 text-xs bg-green-100 hover:bg-green-200 px-2 py-1 rounded disabled:opacity-50 disabled:cursor-not-allowed flex items-center"
                  >
                    <svg v-if="updatingStatus[invoice.id]" class="animate-spin -ml-1 mr-1 h-3 w-3 text-green-600" fill="none" viewBox="0 0 24 24">
                      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    {{ updatingStatus[invoice.id] ? 'Mise à jour...' : 'Marquer Payée' }}
                  </button>
                  <button
                    @click="deleteInvoice(invoice.id)"
                    class="text-red-600 hover:text-red-900 text-xs bg-red-100 hover:bg-red-200 px-2 py-1 rounded"
                  >
                    Supprimer
                  </button>
                </div>
              </td>
            </tr>
            
            <tr v-if="expandedItems[invoice.id]" class="bg-gray-50">
              <td colspan="8" class="px-6 py-4">
                <div class="bg-white rounded-lg p-4 shadow-sm">
                  <h4 class="text-sm font-medium text-gray-900 mb-3">Articles de la facture #{{ invoice.id }}</h4>
                  <div v-if="invoice.relationships.items.data && invoice.relationships.items.data.length > 0" class="space-y-2">
                    <div v-for="(item, index) in invoice.relationships.items.data" :key="index" class="flex justify-between items-center p-3 bg-gray-50 rounded border">
                      <div class="flex-1">
                        <div class="font-medium text-gray-900">{{ item.attributes.description }}</div>
                        <div class="text-sm text-gray-600">Quantité: {{ item.attributes.quantity }}</div>
                      </div>
                      <div class="text-right">
                        <div class="text-sm text-gray-600">Prix unitaire: {{ formatCurrency(item.attributes.unit_price, invoice.attributes.currency) }}</div>
                        <div class="font-medium text-gray-900">Total: {{ formatCurrency(item.attributes.total, invoice.attributes.currency) }}</div>
                      </div>
                    </div>
                  </div>
                  <div v-else class="text-gray-500 text-sm italic">
                    Aucun article trouvé pour cette facture
                  </div>
                </div>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>
    
    <div v-if="showDeletePopup" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
      <div class="relative top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3 text-center">
          <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
            <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.268 19.5c-.77.833.192 2.5 1.732 2.5z"></path>
            </svg>
          </div>
          <h3 class="text-lg font-medium text-gray-900 mt-4">Supprimer la facture</h3>
          <div class="mt-2 px-7 py-3">
            <p class="text-sm text-gray-500">
              Êtes-vous sûr de vouloir supprimer cette facture ? Cette action est irréversible.
            </p>
          </div>
          <div class="mt-4 flex justify-center space-x-3">
            <button
              @click="showDeletePopup = false"
              class="px-4 py-2 bg-gray-300 text-gray-800 rounded-md hover:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-500"
            >
              Annuler
            </button>
            <button
              @click="confirmDelete"
              :disabled="deleting"
              class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center min-w-[100px]"
            >
              <svg v-if="deleting" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
              </svg>
              {{ deleting ? 'Suppression...' : 'Supprimer' }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <div v-if="showModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
      <div class="relative top-20 mx-auto p-5 border w-11/12 max-w-4xl shadow-lg rounded-md bg-white">
        <div class="mt-3">
          <div class="flex justify-between items-center mb-6">
            <h3 class="text-lg font-medium text-gray-900">Nouvelle Facture</h3>
            <button @click="showModal = false" class="text-gray-400 hover:text-gray-600">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
              </svg>
            </button>
          </div>
          
          <form @submit.prevent="createInvoice">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Nom du client</label>
                <input v-model="form.customer_name" type="text" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Devise</label>
                <select v-model="form.currency" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                  <option value="EUR">EUR</option>
                  <option value="USD">USD</option>
                  <option value="GBP">GBP</option>
                </select>
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Date d'échéance</label>
                <input v-model="form.due_at" type="date" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Taux de remise (%)</label>
                <input v-model="form.discount_rate" type="number" step="0.01" min="0" max="100" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
              </div>
            </div>
            
            <div class="mt-6">
              <h3 class="text-lg font-medium mb-4">Articles</h3>
              <div v-for="(item, index) in form.items" :key="index" class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4 p-4 border border-gray-200 rounded-lg">
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                  <input v-model="item.description" type="text" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Quantité</label>
                  <input v-model="item.quantity" type="number" step="0.01" min="0.01" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Prix unitaire</label>
                  <input v-model="item.unit_price" type="number" step="0.01" min="0" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="flex items-end">
                  <button type="button" @click="removeItem(index)" class="bg-red-600 hover:bg-red-700 text-white px-3 py-2 rounded-md text-sm">
                    Supprimer
                  </button>
                </div>
              </div>
              <button type="button" @click="addItem" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-md text-sm">
                Ajouter un article
              </button>
            </div>

            <div class="mt-6 flex justify-end space-x-3">
              <button type="button" @click="showModal = false" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                Annuler
              </button>
              <button 
                type="submit" 
                :disabled="creating"
                class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center min-w-[140px]"
              >
                <svg v-if="creating" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                {{ creating ? 'Création...' : 'Créer la facture' }}
              </button>
          </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, onMounted } from 'vue'
import { invoiceApi } from '../services/api.js'

export default {
  name: 'InvoiceList',
  setup() {
    const showModal = ref(false)
    const showDeletePopup = ref(false)
    const loading = ref(true)
    const deleting = ref(false)
    const updatingStatus = ref({})
    const creating = ref(false)
    const invoices = ref([])
    const expandedItems = ref({})
    const invoiceToDelete = ref(null)
    
    const form = ref({
      customer_name: '',
      currency: 'EUR',
      due_at: '',
      discount_rate: 0,
      items: [
        {
          description: '',
          quantity: 1,
          unit_price: 0
        }
      ]
    })

    const loadInvoices = async () => {
      try {
        loading.value = true
        const response = await invoiceApi.getAll()
        invoices.value = response.data.data || []
      } catch (error) {
        console.error('Erreur lors du chargement des factures:', error)
      } finally {
        loading.value = false
      }
    }

    const createInvoice = async () => {
      try {
        creating.value = true
        await invoiceApi.create(form.value)
        showModal.value = false
        resetForm()
        await loadInvoices()
      } catch (error) {
        console.error('Erreur lors de la création de la facture:', error)
      } finally {
        creating.value = false
      }
    }

    const updateStatus = async (id, status) => {
      try {
        updatingStatus.value[id] = true
        await invoiceApi.updateStatus(id, status)
        await loadInvoices()
      } catch (error) {
        console.error('Erreur lors de la mise à jour du statut:', error)
      } finally {
        updatingStatus.value[id] = false
      }
    }

    const deleteInvoice = (id) => {
      invoiceToDelete.value = id
      showDeletePopup.value = true
    }

    const confirmDelete = async () => {
      try {
        deleting.value = true
        await invoiceApi.delete(invoiceToDelete.value)
        await loadInvoices()
        showDeletePopup.value = false
        invoiceToDelete.value = null
      } catch (error) {
        console.error('Erreur lors de la suppression de la facture:', error)
        showDeletePopup.value = false
        invoiceToDelete.value = null
      } finally {
        deleting.value = false
      }
    }

    const resetForm = () => {
      form.value = {
        customer_name: '',
        currency: 'EUR',
        due_at: '',
        discount_rate: 0,
        items: [
          {
            description: '',
            quantity: 1,
            unit_price: 0
          }
        ]
      }
    }

    const addItem = () => {
      form.value.items.push({
        description: '',
        quantity: 1,
        unit_price: 0
      })
    }

    const removeItem = (index) => {
      if (form.value.items.length > 1) {
        form.value.items.splice(index, 1)
      }
    }

    const formatDate = (dateString) => {
      return new Date(dateString).toLocaleDateString('fr-FR')
    }

    const formatCurrency = (amount, currency = 'EUR') => {
      return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: currency
      }).format(amount)
    }

    const getStatusClass = (status) => {
      const classes = {
        draft: 'bg-gray-100 text-gray-800',
        sent: 'bg-blue-100 text-blue-800',
        paid: 'bg-green-100 text-green-800'
      }
      return classes[status] || 'bg-gray-100 text-gray-800'
    }

    const getStatusLabel = (status) => {
      const labels = {
        draft: 'Brouillon',
        sent: 'Envoyée',
        paid: 'Payée'
      }
      return labels[status] || status
    }

    const toggleItems = (invoiceId) => {
      expandedItems.value[invoiceId] = !expandedItems.value[invoiceId]
    }

    onMounted(() => {
      loadInvoices()
    })

    return {
      showModal,
      showDeletePopup,
      loading,
      deleting,
      updatingStatus,
      creating,
      invoices,
      expandedItems,
      invoiceToDelete,
      form,
      createInvoice,
      updateStatus,
      deleteInvoice,
      confirmDelete,
      toggleItems,
      addItem,
      removeItem,
      formatDate,
      formatCurrency,
      getStatusClass,
      getStatusLabel
    }
  }
}
</script>