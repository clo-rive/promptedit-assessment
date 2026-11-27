import PixelforgeWebhookController from './PixelforgeWebhookController'
import GenerationController from './GenerationController'
import GenerationHistoryController from './GenerationHistoryController'
import Settings from './Settings'
const Controllers = {
    PixelforgeWebhookController: Object.assign(PixelforgeWebhookController, PixelforgeWebhookController),
GenerationController: Object.assign(GenerationController, GenerationController),
GenerationHistoryController: Object.assign(GenerationHistoryController, GenerationHistoryController),
Settings: Object.assign(Settings, Settings),
}

export default Controllers