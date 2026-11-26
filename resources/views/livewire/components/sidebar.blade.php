<aside x-data="{ activeComponent: 'dashboard', activeProjectId: null, projectsOpen: false }"
       x-on:switch-component.window="
            const detail = $event.detail ?? {};
            if (detail.component) {
                activeComponent = detail.component;
                activeProjectId = detail.component === 'project-details' ? Number(detail.data?.project_id) : null;
                projectsOpen = detail.component === 'project-details';
            }
       "
       :class="{'-translate-x-full' : !$store.sidebar.isOpen}"
       class="fixed top-0 z-10 row-start-2 w-full h-full transition-transform bg-canvas border-r border-line
              lg:translate-x-0 lg:static"
>
    <div class="h-full px-3 pb-4 pt-4 overflow-y-auto">
        <div class="flex justify-between items-center mb-4 lg:hidden">
            <button @click="$store.sidebar.isOpen = false"
                    class="p-2 rounded-hover text-content-muted hover:text-content">
                <x-heroicon-o-x-mark class="w-5 h-5" />
            </button>
        </div>
       <ul class="space-y-2 font-medium">
           <li class="flex items-center gap-x-2 p-2 cursor-pointer rounded-lg"
               :class="activeComponent === 'dashboard' ? 'bg-primary-lighter text-primary' : 'text-content-muted hover:text-content hover:bg-line'"
              wire:click="$dispatch('switch-component', { component: 'dashboard' })"
              @click="$store.sidebar.isOpen = false"
          >
             <x-heroicon-o-home class="w-5 h-5" />
             <span>{{ __('Dashboard') }}</span>
          </li>
          <li class="text-content-muted">
             <button type="button"
                   @click="projectsOpen = !projectsOpen"
                  class="w-full p-2 cursor-pointer flex items-center gap-x-2 hover:text-content hover:bg-line rounded-lg"
              >
               <x-heroicon-o-folder-minus class="w-5 h-5" />
               <span class="flex-1">{{__('Projects')}}</span>
                <span class="transition-transform" :class="{'rotate-180': projectsOpen}">
                  <x-heroicon-o-chevron-down class="chevron-icon" />
               </span>
             </button>

             <ul x-ref="scrollContainer" 
                 class="flex flex-col gap-y-3 pl-10 max-h-0 overflow-hidden transition-all relative" 
                  :style="projectsOpen ? 'max-height: ' + $refs.scrollContainer.scrollHeight + 'px' : ''"
             >
                <div x-show="projectsOpen"
                    class="absolute top-0 left-4 w-px bg-line"
                     :style="projectsOpen ? 'height: ' + ($refs.scrollContainer.scrollHeight - 21) + 'px' : ''"
               ></div>

              @foreach ($my_projects as $project) 
                  <li class="text-sm relative p-3" wire:key="{{$project->id}}">
                      <span class="absolute left-[-23px] top-1/2 h-px w-4 bg-line" x-show="projectsOpen"></span>
                     <button type="button"
                              wire:click.prevent="$dispatch('switch-component', @js(['component' => 'project-details', 'data' => ['project_id' => $project->id]]))"
                              @click="$store.sidebar.isOpen = false"
                               class="w-full text-left truncate rounded-lg px-3 py-2 transition-colors focus:outline-none"
                               :class="activeComponent === 'project-details' && activeProjectId === {{ $project->id }} ? 'bg-primary-lighter font-semibold text-primary' : 'text-content-muted hover:text-primary hover:bg-line'">
                           {{$project->title}}
                     </button>
                  </li>
               @endforeach
             </ul>
          </li>
          <li class="flex items-center gap-x-2 p-2 cursor-pointer text-content-muted hover:text-content rounded-lg hover:bg-line">
             <x-heroicon-o-users class="w-5 h-5" />
             <span class="flex-1">{{__('Members')}}</span>
             <x-heroicon-o-chevron-down class="chevron-icon" />
          </li>
          <li class="flex items-center gap-x-2 p-2 cursor-pointer text-content-muted hover:text-content rounded-lg hover:bg-line">
             <x-heroicon-o-cog-6-tooth class="w-5 h-5" />
             <span>{{__('Settings')}}</span>
          </li>
       </ul>
    </div>
</aside>
